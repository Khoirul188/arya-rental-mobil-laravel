<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            // Biaya perawatan yang dicatat otomatis saat perawatan diselesaikan. Unik agar tidak ganda.
            $table->foreignId('maintenance_id')->nullable()->unique()->after('car_id')->constrained('car_maintenance')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('maintenance_id');
        });
    }
};
