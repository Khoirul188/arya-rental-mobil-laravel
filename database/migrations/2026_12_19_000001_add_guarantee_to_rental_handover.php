<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_handover', function (Blueprint $table) {
            // Jaminan lepas kunci: none, cash, motorcycle, id_card, other.
            $table->string('guarantee_type', 20)->default('none')->after('notes');
            $table->unsignedBigInteger('guarantee_value')->nullable()->after('guarantee_type');
            $table->string('guarantee_note')->nullable()->after('guarantee_value');
            $table->dateTime('guarantee_returned_at')->nullable()->after('guarantee_note');
            $table->foreignId('guarantee_returned_by')->nullable()->after('guarantee_returned_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rental_handover', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guarantee_returned_by');
            $table->dropColumn(['guarantee_type', 'guarantee_value', 'guarantee_note', 'guarantee_returned_at']);
        });
    }
};
