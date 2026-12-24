<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Car extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'brand',
        'model',
        'license_plate',
        'year',
        'odometer',
        'transmission',
        'fuel_type',
        'passenger_capacity',
        'price_per_day',
        'description',
        'features',
        'terms',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'status' => CarStatus::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(CarImage::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(CarMaintenance::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Mobil yang tidak terpakai pada periode itu. Bentrok jika
     * existing_start < requested_end AND existing_end > requested_start (PRD 9.1).
     * Pengajuan yang masih pending tidak menahan jadwal.
     */
    public function scopeAvailableBetween(Builder $query, CarbonInterface $start, CarbonInterface $end, ?int $exceptBookingId = null): void
    {
        $query
            ->whereDoesntHave('bookings', fn (Builder $booking) => $booking
                ->where('booking_status', BookingStatus::Approved)
                ->when($exceptBookingId, fn ($q) => $q->whereKeyNot($exceptBookingId))
                // Mobil yang sudah dikembalikan tidak lagi menahan jadwal.
                ->whereDoesntHave('rentalReturn')
                ->where(fn ($q) => $q
                    // Jeda cuci dan cek: sewa lain dianggap lebih panjang di kedua ujungnya.
                    ->where(fn ($overlap) => $overlap
                        ->where('start_at', '<', $end->copy()->addMinutes(\App\Support\RentalPolicy::bufferMinutes()))
                        ->where('end_at', '>', $start->copy()->subMinutes(\App\Support\RentalPolicy::bufferMinutes())))
                    // Lewat jadwal selesai tetapi belum kembali: tetap terpakai (PRD 9.1).
                    ->orWhere(fn ($late) => $late->where('end_at', '<', now())->whereHas('handover'))))
            ->whereDoesntHave('maintenances', fn (Builder $maintenance) => $maintenance
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->where('start_at', '<', $end)
                ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>', $start)));
    }

    public function isAvailableBetween(CarbonInterface $start, CarbonInterface $end, ?int $exceptBookingId = null): bool
    {
        return static::withTrashed()->whereKey($this->id)->availableBetween($start, $end, $exceptBookingId)->exists();
    }

    public function activityGroup(): string
    {
        return 'car';
    }

    public function activityName(): string
    {
        return 'mobil';
    }

    public function activityTitle(): string
    {
        return $this->name.' ('.$this->license_plate.')';
    }
}
