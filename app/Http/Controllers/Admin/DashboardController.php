<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Payment;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Services\PaymentService;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        app(PaymentService::class)->expireOverdue();

        // Uang masuk bulan ini: pembayaran terverifikasi dikurangi pengembalian dana.
        $month = Payment::where('payment_status', PaymentStatus::Verified)
            ->whereBetween('verified_at', [now()->startOfMonth(), now()->endOfMonth()]);

        $search = trim($request->string('q')->toString());
        $status = CarStatus::tryFrom($request->string('status')->toString());

        return view('admin.dashboard', [
            'cars' => Car::with(['category', 'images'])
                ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('license_plate', 'like', "%{$search}%")))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
            'search' => $search,
            'status' => $status,
            'carCounts' => Car::selectRaw('status, count(*) as total')->groupBy('status')->toBase()->pluck('total', 'status'),
            'bookingCounts' => Booking::selectRaw('booking_status, count(*) as total')->groupBy('booking_status')->toBase()->pluck('total', 'booking_status'),
            'pending' => BookingStatus::Pending->value,
            'approved' => BookingStatus::Approved->value,
            'minPrice' => (int) Car::min('price_per_day'),
            'maxPrice' => (int) Car::max('price_per_day'),
            'unchecked' => Payment::where('payment_status', PaymentStatus::Pending)->count(),
            'income' => (int) (clone $month)->where('payment_type', '!=', PaymentType::Refund)->sum('amount')
                - (int) (clone $month)->where('payment_type', PaymentType::Refund)->sum('amount'),
            'driverFee' => (int) Setting::where('key', 'driver_fee_per_day')->value('value'),
        ]);
    }
}
