<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;

/** Sengaja sama dengan jawaban berhasil (termasuk saat dibatasi per menit); tidak membocorkan apakah email ada. */
class ResetLinkNotSent implements FailedPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status = '') {}

    public function toResponse($request)
    {
        return back()->with('status', 'Jika email itu terdaftar pada akun aktif, tautan reset password sudah dikirim. Periksa kotak masuk dan folder spam; tautan berlaku '.config('auth.passwords.users.expire', 60).' menit.');
    }
}
