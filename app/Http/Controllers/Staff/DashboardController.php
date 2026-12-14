<?php

namespace App\Http\Controllers\Staff;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(PaymentService $payments): View
    {
        $payments->expireOverdue();

        $base = fn () => Booking::with(['customer', 'car' => fn ($q) => $q->withTrashed()])
            ->where('booking_status', BookingStatus::Approved);
        $out = fn () => $base()->whereHas('handover')->whereDoesntHave('rentalReturn');

        return view('staff.dashboard', [
            'groups' => [
                'Terlambat kembali' => $out()->where('end_at', '<', now())->orderBy('end_at')->get(),
                'Harus kembali hari ini' => $out()->whereBetween('end_at', [now(), now()->endOfDay()])->orderBy('end_at')->get(),
                // Termasuk yang jadwalnya sudah lewat tetapi mobilnya belum diambil.
                'Diambil hari ini' => $base()->whereDoesntHave('handover')->where('start_at', '<=', now()->endOfDay())->orderBy('start_at')->get(),
                'Diambil besok' => $base()->whereDoesntHave('handover')->whereBetween('start_at', [now()->addDay()->startOfDay(), now()->addDay()->endOfDay()])->orderBy('start_at')->get(),
            ],
        ]);
    }
}
