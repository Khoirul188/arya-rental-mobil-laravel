<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_handover', function (Blueprint $table) {
            // Bagian uang jaminan tunai yang dipotong untuk denda, kerusakan, atau biaya lain.
            $table->unsignedBigInteger('guarantee_deducted')->default(0)->after('guarantee_value');
        });
    }

    public function down(): void
    {
        Schema::table('rental_handover', function (Blueprint $table) {
            $table->dropColumn('guarantee_deducted');
        });
    }
};
