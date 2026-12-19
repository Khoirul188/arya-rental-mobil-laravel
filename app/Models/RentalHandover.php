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
        'guarantee_type',
        'guarantee_value',
        'guarantee_deducted',
        'guarantee_note',
        'guarantee_returned_at',
        'guarantee_returned_by',
    ];

    public const GUARANTEES = [
        'cash' => 'Uang tunai',
        'motorcycle' => 'Sepeda motor',
        'id_card' => 'Kartu identitas tambahan',
        'other' => 'Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'handover_date' => 'datetime',
            'guarantee_returned_at' => 'datetime',
        ];
    }

    /** Jaminan ada dan belum dikembalikan ke pelanggan. */
    public function guaranteeHeld(): bool
    {
        return $this->guarantee_type !== 'none' && $this->guarantee_returned_at === null;
    }

    public function guaranteeLabel(): string
    {
        $label = self::GUARANTEES[$this->guarantee_type] ?? 'Tanpa jaminan';

        return $label.($this->guarantee_value ? ' Rp'.number_format($this->guarantee_value, 0, ',', '.') : '')
            .($this->guarantee_note ? ' ('.$this->guarantee_note.')' : '');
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
