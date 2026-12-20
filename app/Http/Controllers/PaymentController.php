<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Halaman bayar pelanggan. Aksesnya lewat tautan berisi token acak 64 karakter,
 * yang hanya diberikan setelah kode dan nomor cocok, atau dikirim Admin.
 */
class PaymentController extends Controller
{
    public function show(PaymentService $payments, string $token): Response
    {
        $payments->expireOverdue();
        $booking = $this->booking($token);

        return $this->private('site.payment', [
            'booking' => $booking,
            'summary' => PaymentService::summary($booking),
            'options' => PaymentService::options($booking),
            'waiting' => PaymentService::hasPending($booking),
            'banks' => PaymentService::bankAccounts(),
        ]);
    }

    public function store(Request $request, PaymentService $payments, string $token): RedirectResponse
    {
        $booking = $this->booking($token);
        $data = $request->validate([
            'type' => ['required', Rule::in(['down_payment', 'full_payment', 'remaining'])],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'proof.required' => 'Pilih foto atau PDF bukti transfer.',
            'proof.mimes' => 'Bukti harus berupa JPG, PNG, WEBP, atau PDF.',
            'proof.max' => 'Ukuran bukti maksimal 4 MB.',
            'proof.uploaded' => 'Bukti gagal diunggah. Coba berkas yang lebih kecil.',
        ]);

        $payment = $payments->submitProof($booking, $data['type'], $data['proof']);

        \App\Support\Notice::toPermission('payments.verify', 'Bukti pembayaran baru '.$booking->booking_code,
            $payment->payment_type->label().' Rp'.number_format((int) $payment->amount, 0, ',', '.').' menunggu verifikasi.',
            route('admin.payments.index'));

        return redirect()->route('booking.payment', $token)->with('sent', true);
    }

    public function receipt(string $token): Response
    {
        $booking = $this->booking($token);
        abort_if(PaymentService::summary($booking)['paid'] === 0, 404);

        return $this->private('receipt', ['booking' => $booking, 'summary' => PaymentService::summary($booking)]);
    }

    /** Invoice PDF untuk pelanggan, hanya setelah pemesanan disetujui. */
    public function invoice(string $token)
    {
        $booking = $this->booking($token);
        abort_unless(in_array($booking->booking_status, [BookingStatus::Approved, BookingStatus::Completed], true), 404);
        $booking->load('rentalReturn');

        return \App\Support\Pdf::download('pdf.invoice', ['booking' => $booking, 'summary' => PaymentService::summary($booking), 'site' => PublicController::site()], 'invoice-'.$booking->booking_code.'.pdf')
            ->withHeaders(['Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    private function booking(string $token): Booking
    {
        return Booking::with(['car' => fn ($q) => $q->withTrashed(), 'customer', 'payments'])
            ->where('access_token', $token)
            ->firstOrFail();
    }

    /** Alamat halaman ini rahasia: jangan disimpan cache, diindeks, atau dikirim sebagai referrer. */
    private function private(string $view, array $data): Response
    {
        return response()->view($view, $data + ['site' => PublicController::site()])->withHeaders([
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
