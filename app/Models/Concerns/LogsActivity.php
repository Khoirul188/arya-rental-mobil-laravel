<?php

namespace App\Models\Concerns;

use App\Support\Activity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Mencatat tambah, ubah, dan hapus ke log aktivitas. Hanya aksi pengguna yang login yang dicatat,
 * sehingga seeder dan factory tidak memenuhi log.
 *
 * Model yang memakainya wajib punya: activityGroup(), activityName(), activityTitle().
 */
trait LogsActivity
{
    /** Kolom yang tidak pernah ditulis nilainya ke log. */
    private const ACTIVITY_HIDDEN = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'];

    private const ACTIVITY_SKIP = ['created_at', 'updated_at', 'deleted_at', 'email_verified_at'];

    private const ACTIVITY_LABELS = [
        'name' => 'nama', 'phone' => 'telepon', 'address' => 'alamat', 'is_active' => 'aktif', 'price_per_day' => 'harga/hari',
        'license_plate' => 'plat', 'odometer' => 'odometer (km)', 'transmission' => 'transmisi', 'fuel_type' => 'bahan bakar', 'passenger_capacity' => 'kursi',
        'description' => 'deskripsi', 'category_id' => 'kategori', 'amount' => 'jumlah', 'expense_date' => 'tanggal',
        'value' => 'nilai', 'title' => 'judul', 'discount_type' => 'jenis diskon', 'discount_value' => 'nilai diskon',
        'starts_at' => 'mulai', 'ends_at' => 'selesai', 'is_published' => 'tayang', 'customer_name' => 'nama pelanggan',
        'content' => 'isi', 'rating' => 'bintang', 'code' => 'kode', 'category' => 'kategori', 'features' => 'fasilitas', 'image_path' => 'gambar', 'photo_path' => 'foto', 'question' => 'pertanyaan', 'answer' => 'jawaban', 'sort_order' => 'urutan',
    ];

    public static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            if (Auth::check()) {
                Activity::record($model->activityGroup().'.created', $model, 'Menambah '.$model->activityName().' '.$model->activityTitle());
            }
        });

        static::updated(function ($model) {
            $changes = Auth::check() ? $model->activityChanges() : '';

            if ($changes !== '') {
                Activity::record($model->activityGroup().'.updated', $model, 'Mengubah '.$model->activityName().' '.$model->activityTitle().': '.$changes);
            }
        });

        static::deleted(function ($model) {
            if (Auth::check()) {
                Activity::record($model->activityGroup().'.deleted', $model, 'Menghapus '.$model->activityName().' '.$model->activityTitle());
            }
        });
    }

    /** Ringkasan kolom yang berubah, nilai kolom rahasia tidak ikut ditulis. */
    public function activityChanges(): string
    {
        $parts = [];

        foreach ($this->getChanges() as $key => $new) {
            if (in_array($key, self::ACTIVITY_SKIP, true)) {
                continue;
            }

            $label = self::ACTIVITY_LABELS[$key] ?? str_replace('_', ' ', $key);

            if (in_array($key, self::ACTIVITY_HIDDEN, true)) {
                $parts[] = $label.' diubah';

                continue;
            }

            $parts[] = $label.' '.$this->activityValue($this->getRawOriginal($key)).' → '.$this->activityValue($new);
        }

        return implode('; ', $parts);
    }

    private function activityValue(mixed $value): string
    {
        $text = $value === null || $value === '' ? '-' : (string) $value;

        return Str::limit($text, 40, '...');
    }
}
