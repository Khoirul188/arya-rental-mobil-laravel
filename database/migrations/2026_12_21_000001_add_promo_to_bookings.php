<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Kode disalin ke pemesanan, jadi promo yang dihapus atau diubah tidak mengubah riwayat.
            $table->foreignId('promo_id')->nullable()->after('discount_amount')->constrained()->nullOnDelete();
            $table->string('promo_code', 30)->nullable()->after('promo_id');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_id');
            $table->dropColumn('promo_code');
        });
    }
};
