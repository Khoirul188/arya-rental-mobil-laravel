<?php

use App\Services\PaymentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tahap 7: ubah pemesanan yang lewat batas bayar menjadi kedaluwarsa.
Artisan::command('bookings:expire', function (PaymentService $payments) {
    $this->info($payments->expireOverdue().' pemesanan kedaluwarsa.');
})->purpose('Tandai pemesanan yang lewat batas pembayaran');

Schedule::command('bookings:expire')->everyFiveMinutes()->withoutOverlapping();
