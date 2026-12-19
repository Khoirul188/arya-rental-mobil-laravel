<?php

namespace App\Support;

use App\Enums\RentalType;
use App\Models\Setting;

/**
 * Aturan waktu sewa. Nilai awal adalah asumsi dan bisa diubah Admin di menu Pengaturan.
 */
class RentalPolicy
{
    public const DEFAULTS = [
        'min_lead_minutes' => 120,        // pesan paling cepat berapa menit sebelum mulai
        'min_hours_self_drive' => 24,     // durasi minimal lepas kunci
        'min_hours_with_driver' => 12,    // durasi minimal dengan sopir
        'payment_grace_minutes' => 60,    // toleransi bayar/disetujui setelah jadwal mulai
        'early_pickup_minutes' => 120,    // mobil boleh diambil paling awal
        'buffer_minutes' => 60,           // jeda cuci dan cek antar sewa mobil yang sama
    ];

    public static function get(string $key): int
    {
        $value = Setting::where('key', $key)->value('value');

        return $value === null || $value === '' ? self::DEFAULTS[$key] : (int) $value;
    }

    public static function leadMinutes(): int
    {
        return self::get('min_lead_minutes');
    }

    public static function minHours(RentalType $type): int
    {
        return self::get($type === RentalType::WithDriver ? 'min_hours_with_driver' : 'min_hours_self_drive');
    }

    public static function graceMinutes(): int
    {
        return self::get('payment_grace_minutes');
    }

    public static function earlyPickupMinutes(): int
    {
        return self::get('early_pickup_minutes');
    }

    public static function bufferMinutes(): int
    {
        return self::get('buffer_minutes');
    }

    /** 120 -> "2 jam", 90 -> "90 menit" */
    public static function human(int $minutes): string
    {
        return $minutes % 60 === 0 ? ($minutes / 60).' jam' : $minutes.' menit';
    }
}
