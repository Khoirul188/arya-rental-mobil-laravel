<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use LogsActivity;

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Nilai pengaturan dengan cache selama satu permintaan, supaya daftar yang menghitung tagihan
     * per baris tidak mengulang query yang sama. Cache dibersihkan setiap pengaturan disimpan atau dihapus.
     */
    public static function read(string $key): ?string
    {
        return Cache::driver('array')->rememberForever('setting.'.$key, fn () => [static::where('key', $key)->value('value')])[0];
    }

    protected static function booted(): void
    {
        $forget = fn (Setting $setting) => Cache::driver('array')->forget('setting.'.$setting->key);
        static::saved($forget);
        static::deleted($forget);
    }

    public function activityGroup(): string
    {
        return 'setting';
    }

    public function activityName(): string
    {
        return 'pengaturan';
    }

    public function activityTitle(): string
    {
        return $this->key;
    }
}
