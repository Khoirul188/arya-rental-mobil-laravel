<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\RentalType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_code',
        'access_token',
        'customer_id',
        'car_id',
        'rental_type',
        'start_at',
        'end_at',
        'pickup_location',
        'return_location',
        'total_days',
        'price_per_day',
        'driver_fee_per_day',
        'driver_fee_total',
        'discount_amount',
        'promo_id',
        'promo_code',
        'total_price',
        'booking_status',
        'notes',
        'approved_by',
        'approved_at',
        'payment_due_at',
    ];

    protected function casts(): array
    {
        return [
            'rental_type' => RentalType::class,
            'booking_status' => BookingStatus::class,
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'approved_at' => 'datetime',
            'payment_due_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BookingDocument::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function handover(): HasOne
    {
        return $this->hasOne(RentalHandover::class);
    }

    public function rentalReturn(): HasOne
    {
        return $this->hasOne(RentalReturn::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(VehicleInspection::class);
    }

    public function driverAssignments(): HasMany
    {
        return $this->hasMany(DriverAssignment::class);
    }
}
