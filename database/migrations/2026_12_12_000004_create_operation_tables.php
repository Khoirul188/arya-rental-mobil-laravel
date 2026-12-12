<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_handover', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('handover_date');
            $table->unsignedTinyInteger('fuel_level');
            $table->unsignedInteger('odometer');
            $table->text('condition_notes')->nullable();
            $table->string('handover_photo')->nullable();
            $table->string('customer_signature')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('rental_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('return_date');
            $table->unsignedTinyInteger('fuel_level');
            $table->unsignedInteger('odometer');
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedBigInteger('late_fee')->default(0);
            $table->unsignedBigInteger('damage_fee')->default(0);
            $table->unsignedBigInteger('additional_fee')->default(0);
            $table->unsignedBigInteger('total_additional_fee')->default(0);
            $table->text('condition_notes')->nullable();
            $table->string('return_photo')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('car_id')->constrained()->restrictOnDelete();
            $table->string('inspection_type', 20);
            $table->foreignId('inspected_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('inspection_date');
            $table->string('condition_status', 30);
            $table->text('notes')->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();
        });

        Schema::create('driver_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('driver_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('assigned_at');
            $table->string('task_status', 20)->default('assigned');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['driver_id', 'task_status']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 50);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('amount');
            $table->date('expense_date')->index();
            $table->string('proof_file')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('driver_assignments');
        Schema::dropIfExists('vehicle_inspections');
        Schema::dropIfExists('rental_returns');
        Schema::dropIfExists('rental_handover');
    }
};
