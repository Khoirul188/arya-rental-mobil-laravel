<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->index();
            $table->string('email')->nullable();
            $table->text('address');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 20)->unique();
            $table->string('access_token', 64)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('car_id')->constrained()->restrictOnDelete();
            $table->string('rental_type', 20);
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('pickup_location');
            $table->string('return_location');
            $table->unsignedSmallInteger('total_days');
            $table->unsignedBigInteger('price_per_day');
            $table->unsignedBigInteger('driver_fee_per_day')->default(0);
            $table->unsignedBigInteger('driver_fee_total')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('total_price');
            $table->string('booking_status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->dateTime('payment_due_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['car_id', 'booking_status', 'start_at', 'end_at']);
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20);
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('booking_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('document_type', 30);
            $table->string('file_path');
            $table->string('verification_status', 20)->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('payment_code', 30)->unique();
            $table->string('payment_type', 20);
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 20);
            $table->dateTime('payment_date');
            $table->string('proof_image')->nullable();
            $table->string('payment_status', 20)->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['payment_status', 'payment_date']);
        });

        // Constraint CHECK hanya untuk MySQL/MariaDB (SQLite dipakai saat testing).
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_period CHECK (end_at > start_at)');
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT chk_bookings_days CHECK (total_days >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_documents');
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('customers');
    }
};
