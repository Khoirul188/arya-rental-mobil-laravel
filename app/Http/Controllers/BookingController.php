<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Car;
use App\Services\BookingService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pemesanan dari sisi pelanggan (tanpa login). */
class BookingController extends Controller
{
    /** Pengajuan menunggu yang boleh dimiliki satu nomor, untuk menahan spam. */
    private const MAX_PENDING = 3;

    public function store(StoreBookingRequest $request, BookingService $bookings, string $car): RedirectResponse
    {
        $car = Car::where('slug', $car)->where('status', CarStatus::Active)->firstOrFail();
        $data = $request->validated();

        $pending = Booking::where('booking_status', BookingStatus::Pending)
            ->whereHas('customer', fn ($q) => $q->where('phone', $data['phone']))
            ->count();

        if ($pending >= self::MAX_PENDING) {
            return back()->withInput()->withErrors([
                'phone' => 'Nomor ini masih punya '.$pending.' pengajuan menunggu. Tunggu konfirmasi Admin.',
            ]);
        }

        $booking = $bookings->create($car, $data);

        \App\Support\Notice::toPermission('bookings.approve', 'Pemesanan baru '.$booking->booking_code,
            $booking->customer->name.' memesan '.$car->name.', '.$booking->start_at->format('d/m/Y H:i').' - '.$booking->end_at->format('d/m/Y H:i'),
            route('admin.bookings.show', $booking));

        // Redirect agar memuat ulang halaman tidak mengirim pengajuan dua kali.
        return redirect()->route('booking.done')->with('booking_id', $booking->id);
    }

    public function done(Request $request): View|RedirectResponse
    {
        $booking = Booking::with('car')->find($request->session()->get('booking_id'));

        if (! $booking) {
            return redirect()->route('booking.status');
        }

        $request->session()->keep('booking_id');

        return view('site.booked', ['site' => PublicController::site(), 'booking' => $booking]);
    }

    public function status(): View
    {
        return view('site.status', ['site' => PublicController::site(), 'booking' => null, 'searched' => false, 'code' => '', 'phone' => '']);
    }

    /** Status hanya tampil jika kode DAN nomor WhatsApp cocok (PRD 9.5). */
    public function check(Request $request): View
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
        ], ['required' => 'Isi kode booking dan nomor WhatsApp.']);

        app(\App\Services\PaymentService::class)->expireOverdue();
        $code = strtoupper(trim($data['code']));
        $phone = Phone::normalize($data['phone']);

        $booking = Booking::with(['car' => fn ($q) => $q->withTrashed(), 'statusHistories'])
            ->where('booking_code', $code)
            ->whereHas('customer', fn ($q) => $q->where('phone', $phone))
            ->first();

        return view('site.status', [
            'site' => PublicController::site(),
            'booking' => $booking,
            // Pesan sama untuk kode salah maupun nomor salah, agar kode tidak bisa ditebak-tebak.
            'searched' => true,
            'code' => $code,
            'phone' => $data['phone'],
        ]);
    }
}
