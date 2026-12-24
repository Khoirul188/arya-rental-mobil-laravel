<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PublicController;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request): View
    {
        $status = PaymentStatus::tryFrom($request->string('status')->toString()) ?? PaymentStatus::Pending;

        return view('admin.payments.index', [
            'payments' => Payment::with('booking.customer')
                ->where('payment_status', $status)
                ->latest('payment_date')
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString(),
            'counts' => Payment::selectRaw('payment_status, count(*) as total')->groupBy('payment_status')->toBase()->pluck('total', 'payment_status'),
            'status' => $status,
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $request->validate(['choice' => ['nullable', 'in:dp,full,custom']]);
        $summary = PaymentService::summary($booking);

        // DP dan pelunasan dihitung server, jadi tidak bisa salah ketik.
        if ($request->input('choice') === 'dp') {
            if ($summary['net'] > 0 || $summary['dp'] >= $summary['remaining']) {
                return back()->withInput()->withErrors(['payment' => 'DP tidak tersedia untuk pemesanan ini. Pilih bayar penuh atau nominal lain.']);
            }
            $request->merge(['amount' => $summary['dp']]);
        } elseif ($request->input('choice') === 'full') {
            $request->merge(['amount' => $summary['remaining']]);
        }

        $input = $this->input($request);

        // Nominal di luar ketentuan harus ada alasannya.
        if ($request->input('choice') === 'custom' && ! in_array($input['amount'], [$summary['dp'], $summary['remaining']], true) && blank($input['note'])) {
            return back()->withInput()->withErrors(['note' => 'Tulis catatan untuk nominal di luar DP atau pelunasan, misalnya "DP disepakati lewat WhatsApp".']);
        }

        $this->payments->record($booking, $request->user(), ...$input);

        return back()->with('status', 'Pembayaran dicatat.');
    }

    public function refund(Request $request, Booking $booking): RedirectResponse
    {
        $this->payments->refund($booking, $request->user(), ...$this->input($request));

        return back()->with('status', 'Pengembalian dana dicatat.');
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $this->payments->verify($payment, $request->user());

        return back()->with('status', 'Pembayaran diverifikasi.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $reason = $request->validate(
            ['reason' => ['required', 'string', 'max:500']],
            ['reason.required' => 'Tulis alasan penolakan. Pelanggan bisa membacanya.'],
        )['reason'];

        $this->payments->reject($payment, $request->user(), $reason);

        return back()->with('status', 'Bukti pembayaran ditolak.');
    }

    public function proof(Payment $payment): StreamedResponse
    {
        abort_unless($payment->proof_image && Storage::disk('local')->exists($payment->proof_image), 404);

        return Storage::disk('local')->response($payment->proof_image, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function receipt(Booking $booking): View
    {
        $booking->load(['car' => fn ($q) => $q->withTrashed(), 'customer', 'payments']);

        return view('receipt', ['booking' => $booking, 'summary' => PaymentService::summary($booking), 'site' => PublicController::site()]);
    }

    public function invoice(Booking $booking)
    {
        abort_unless(in_array($booking->booking_status, [BookingStatus::Approved, BookingStatus::Completed, BookingStatus::Cancelled, BookingStatus::NoShow], true), 404);
        $booking->load(['car' => fn ($q) => $q->withTrashed(), 'customer', 'payments', 'rentalReturn']);

        return \App\Support\Pdf::download('pdf.invoice', ['booking' => $booking, 'summary' => PaymentService::summary($booking), 'site' => PublicController::site()], 'invoice-'.$booking->booking_code.'.pdf');
    }

    /** @return array{amount:int, method:PaymentMethod, note:?string, proof:?UploadedFile} */
    private function input(Request $request): array
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::enum(PaymentMethod::class)->except(PaymentMethod::Guarantee)],
            'note' => ['nullable', 'string', 'max:500'],
            // Tunai tidak punya bukti, jadi berkasnya diabaikan.
            'proof' => ['exclude_unless:method,bank_transfer', 'required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'proof.required' => 'Transfer bank wajib disertai bukti.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
            'proof.max' => 'Ukuran bukti maksimal 4 MB.',
            'proof.uploaded' => 'Bukti gagal diunggah. Coba berkas yang lebih kecil.','amount.required' => 'Isi nominalnya.', 'amount.integer' => 'Nominal harus angka tanpa titik.', 'amount.min' => 'Nominal harus lebih dari 0.']);

        return ['amount' => (int) $data['amount'], 'method' => PaymentMethod::from($data['method']), 'note' => $data['note'] ?? null, 'proof' => $data['proof'] ?? null];
    }
}
