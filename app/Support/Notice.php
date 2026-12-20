<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\InternalNotice;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/** Mengirim pemberitahuan internal. Gagal mengirim tidak boleh membatalkan pekerjaan utamanya. */
class Notice
{
    /** Ke semua akun aktif yang punya izin tertentu. */
    public static function toPermission(string $permission, string $title, string $body, string $url): void
    {
        try {
            $users = User::permission($permission)->where('is_active', true)->get();

            self::send($users->all(), $title, $body, $url);
        } catch (Throwable $error) {
            report($error);
        }
    }

    /** Ke satu akun, misalnya sopir yang baru ditugaskan. */
    public static function toUser(int $userId, string $title, string $body, string $url): void
    {
        try {
            $user = User::where('is_active', true)->find($userId);

            if ($user) {
                self::send([$user], $title, $body, $url);
            }
        } catch (Throwable $error) {
            report($error);
        }
    }

    /** @param  array<int, User>  $users */
    private static function send(array $users, string $title, string $body, string $url): void
    {
        if ($users !== []) {
            Notification::send($users, new InternalNotice($title, Str::limit($body, 200, '...'), $url));
        }
    }
}
