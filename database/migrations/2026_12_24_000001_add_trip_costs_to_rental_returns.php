<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_returns', function (Blueprint $table) {
            // Biaya perjalanan yang ditagihkan ke pelanggan saat mobil kembali.
            $table->unsignedBigInteger('outstation_fee')->default(0)->after('damage_fee');
            $table->unsignedBigInteger('fuel_fee')->default(0)->after('outstation_fee');
            $table->unsignedBigInteger('toll_fee')->default(0)->after('fuel_fee');
        });
    }

    public function down(): void
    {
        Schema::table('rental_returns', fn (Blueprint $table) => $table->dropColumn(['outstation_fee', 'fuel_fee', 'toll_fee']));
    }
};
