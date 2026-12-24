<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalReturn extends Model
{
    protected $fillable = [
        'booking_id',
        'staff_id',
        'return_date',
        'fuel_level',
        'odometer',
        'late_minutes',
        'late_fee',
        'damage_fee',
        'outstation_fee',
        'fuel_fee',
        'toll_fee',
        'additional_fee',
        'total_additional_fee',
        'condition_notes',
        'return_photo',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
