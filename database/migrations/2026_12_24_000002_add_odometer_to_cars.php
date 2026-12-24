<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            // Odometer terakhir mobil (km). Diperbarui otomatis saat mobil dikembalikan.
            $table->unsignedInteger('odometer')->default(0)->after('year');
        });

        // Mobil yang sudah ada: ambil angka tertinggi dari catatan serah terima dan pengembalian.
        foreach (DB::table('cars')->pluck('id') as $carId) {
            $returned = (int) DB::table('rental_returns')->join('bookings', 'bookings.id', '=', 'rental_returns.booking_id')
                ->where('bookings.car_id', $carId)->max('rental_returns.odometer');
            $handed = (int) DB::table('rental_handover')->join('bookings', 'bookings.id', '=', 'rental_handover.booking_id')
                ->where('bookings.car_id', $carId)->max('rental_handover.odometer');

            DB::table('cars')->where('id', $carId)->update(['odometer' => max($returned, $handed)]);
        }
    }

    public function down(): void
    {
        Schema::table('cars', fn (Blueprint $table) => $table->dropColumn('odometer'));
    }
};
