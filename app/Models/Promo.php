<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code',
        'title',
        'description',
        'image_path',
        'discount_type',
        'discount_value',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public const TYPES = ['percent' => 'Persen (%)', 'fixed' => 'Potongan tetap (Rp)'];

    /** Promo yang aktif dan periodenya mencakup tanggal tertentu (default hari ini). */
    public function scopeCurrent(Builder $query, ?string $date = null): Builder
    {
        $date ??= now()->toDateString();

        return $query->where('is_active', true)->whereDate('starts_at', '<=', $date)->whereDate('ends_at', '>=', $date);
    }

    /** Mencari promo yang bisa dipakai hari ini. Kode tidak peka huruf besar/kecil. */
    public static function findUsable(string $code): ?self
    {
        return static::current()->where('code', strtoupper(trim($code)))->first();
    }

    /** Diskon hanya untuk tarif mobil, tidak untuk biaya sopir, dan tidak pernah melebihi tarif mobil. */
    public function discountFor(int $rentalSubtotal): int
    {
        $discount = $this->discount_type === 'percent'
            ? intdiv($rentalSubtotal * (int) $this->discount_value, 100)
            : (int) $this->discount_value;

        return max(0, min($discount, $rentalSubtotal));
    }

    public function discountLabel(): string
    {
        return $this->discount_type === 'percent'
            ? 'Diskon '.$this->discount_value.'%'
            : 'Potongan Rp'.number_format((int) $this->discount_value, 0, ',', '.');
    }

    public function activityGroup(): string
    {
        return 'promo';
    }

    public function activityName(): string
    {
        return 'promo';
    }

    public function activityTitle(): string
    {
        return $this->code;
    }
}
