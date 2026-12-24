<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AssignmentStatus;
use App\Enums\BookingStatus;
use App\Enums\RentalType;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\DriverService;
use App\Services\RentalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RentalController extends Controller
{
    public function __construct(private RentalService $rentals) {}

    /** Daftar kerja harian: akan diambil, sedang disewa, dan menunggu penyelesaian. */
    public function index(): View
    {
        $base = fn () => Booking::with(['customer', 'car' => fn ($q) => $q->withTrashed()])
            ->where('booking_status', BookingStatus::Approved);

        return view('admin.rentals.index', [
            'groups' => [
                'Butuh sopir' => $base()->where('rental_type', RentalType::WithDriver)->whereDoesntHave('rentalReturn')
                    ->whereDoesntHave('driverAssignments', fn ($q) => $q->whereIn('task_status', [...DriverService::ACTIVE, AssignmentStatus::Completed]))
                    ->orderBy('start_at')->get(),
                'Sedang disewa' => $base()->whereHas('handover')->whereDoesntHave('rentalReturn')->orderBy('end_at')->get(),
                'Akan diambil' => $base()->whereDoesntHave('handover')->orderBy('start_at')->get(),
                'Sudah kembali, belum diselesaikan' => $base()->whereHas('rentalReturn')->orderBy('end_at')->get(),
            ],
        ]);
    }

    public function handover(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate($this->common('handover_date') + [
            'documents_checked' => $booking->rental_type->value === 'self_drive' ? ['accepted'] : ['nullable'],
            'guarantee_type' => ['nullable', 'in:none,'.implode(',', array_keys(\App\Models\RentalHandover::GUARANTEES))],
            'guarantee_value' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'guarantee_note' => ['nullable', 'string', 'max:200'],
        ], $this->messages());

        $type = $data['guarantee_type'] ?? 'none';

        if ($booking->rental_type === RentalType::SelfDrive) {
            if ($type === 'cash' && empty($data['guarantee_value'])) {
                return back()->withInput()->withErrors(['guarantee_value' => 'Isi nominal uang jaminan.']);
            }

            if (! in_array($type, ['none', 'cash'], true) && blank($data['guarantee_note'] ?? null)) {
                return back()->withInput()->withErrors(['guarantee_note' => 'Tulis keterangan jaminan, misalnya plat nomor motor atau jenis kartunya.']);
            }
        }

        $this->rentals->handover($booking, $request->user(), $data, $data['photo']);

        return back()->with('status', 'Serah terima dicatat.');
    }

    public function return(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate($this->common('return_date') + [
            'condition' => ['required', 'in:good,needs_repair'],
            'damage_fee' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'outstation_fee' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'fuel_fee' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'toll_fee' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'additional_fee' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'waive_late' => ['nullable', 'boolean'],
        ], $this->messages());

        // Biaya, pembebasan denda, dan kerusakan harus ada penjelasannya.
        if (blank($data['condition_notes'] ?? null)
            && (($data['damage_fee'] ?? 0) > 0 || ($data['additional_fee'] ?? 0) > 0 || ($data['outstation_fee'] ?? 0) > 0 || ($data['fuel_fee'] ?? 0) > 0 || ($data['toll_fee'] ?? 0) > 0 || ! empty($data['waive_late']) || $data['condition'] === 'needs_repair')) {
            return back()->withInput()->withErrors(['condition_notes' => 'Tulis catatan untuk menjelaskan biaya, pembebasan denda, atau kerusakan.']);
        }

        $this->rentals->returnCar($booking, $request->user(), $data, $data['photo']);

        $message = 'Pengembalian dicatat.';
        $upcoming = Booking::where('car_id', $booking->car_id)->whereKeyNot($booking->id)
            ->where('booking_status', BookingStatus::Approved)->whereDoesntHave('handover')->pluck('booking_code');

        if ($data['condition'] === 'needs_repair' && $upcoming->isNotEmpty()) {
            $message .= ' Mobil masuk perawatan, padahal masih ada pemesanan disetujui: '.$upcoming->implode(', ').'. Hubungi pelanggannya.';
        }

        return back()->with('status', $message);
    }

    public function noShow(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:300']]);
        $bookings->noShow($booking, $request->user(), $data['note'] ?? null);

        return back()->with('status', 'Pemesanan ditandai tidak datang. DP tidak dikembalikan, jadwal mobil sudah dibebaskan.');
    }

    public function complete(Request $request, Booking $booking): RedirectResponse
    {
        $this->rentals->complete($booking, $request->user());

        return back()->with('status', 'Pemesanan selesai.');
    }

    public function returnGuarantee(Request $request, Booking $booking): RedirectResponse
    {
        $plan = $this->rentals->returnGuarantee($booking, $request->user());
        $rupiah = fn (int $n) => 'Rp'.number_format($n, 0, ',', '.');

        $message = 'Jaminan diselesaikan.';

        if ($plan['deduct'] > 0) {
            $message .= ' Dipotong '.$rupiah($plan['deduct']).' untuk tagihan.';
        }

        if ($plan['refund'] > 0) {
            $message .= ' Kembalikan uang tunai '.$rupiah($plan['refund']).' ke pelanggan.';
        }

        if ($plan['remaining_after'] > 0) {
            $message .= ' Sisa tagihan '.$rupiah($plan['remaining_after']).' masih harus dibayar pelanggan.';
        }

        return back()->with('status', $message);
    }

    public function photo(Booking $booking, string $kind): StreamedResponse
    {
        $path = $kind === 'serah' ? $booking->handover?->handover_photo : $booking->rentalReturn?->return_photo;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array<string, array<int, string>> */
    private function common(string $dateField): array
    {
        return [
            $dateField => ['required', 'date', 'before_or_equal:'.now()->addMinutes(5)->format('Y-m-d H:i:s')],
            'odometer' => ['required', 'integer', 'min:0', 'max:5000000'],
            'fuel_level' => ['required', 'integer', 'between:0,8'],
            'condition_notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus angka tanpa titik.',
            'before_or_equal' => ':attribute tidak boleh di masa depan.',
            'documents_checked.accepted' => 'Cocokkan KTP dan SIM asli, lalu centang kotaknya.',
            'photo.mimes' => 'Foto harus berupa JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 4 MB.',
            'photo.uploaded' => 'Foto gagal diunggah. Coba berkas yang lebih kecil.',
        ];
    }
}
