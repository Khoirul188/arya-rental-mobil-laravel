<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalHandover extends Model
{
    protected $table = 'rental_handover';

    protected $fillable = [
        'booking_id',
        'staff_id',
        'handover_date',
        'fuel_level',
        'odometer',
        'condition_notes',
        'handover_photo',
        'customer_signature',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'handover_date' => 'datetime',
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
