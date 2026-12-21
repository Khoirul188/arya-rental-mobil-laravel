<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/** Pencatat log aktivitas (PRD SYS-02). Gagal mencatat tidak boleh membatalkan pekerjaan utamanya. */
class Activity
{
    /**
     * @param  User|int|null|false  $actor  false = pengguna yang sedang login, null = tanpa pengguna (pelanggan atau sistem)
     */
    public static function record(string $action, ?Model $subject, string $description, User|int|null|false $actor = false): void
    {
        try {
            $userId = match (true) {
                $actor === false => Auth::id(),
                $actor instanceof User => $actor->id,
                default => $actor,
            };

            ActivityLog::create([
                'user_id' => $userId,
                'action' => $action,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'description' => Str::limit($description, 900, '...'),
                'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (Throwable $error) {
            report($error);
        }
    }

    /** Nama golongan log (bagian sebelum titik) beserta labelnya, dipakai untuk filter. */
    public const GROUPS = [
        'auth' => 'Login',
        'booking' => 'Pemesanan',
        'payment' => 'Pembayaran',
        'handover' => 'Serah terima',
        'return' => 'Pengembalian',
        'assignment' => 'Penugasan sopir',
        'maintenance' => 'Perawatan',
        'car' => 'Mobil',
        'category' => 'Kategori',
        'user' => 'Pengguna',
        'expense' => 'Pengeluaran',
        'setting' => 'Pengaturan',
        'promo' => 'Promo',
        'testimonial' => 'Testimoni',
        'faq' => 'FAQ',
    ];
}
