<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/** Jawaban sama untuk email terdaftar maupun tidak, supaya alamat email tidak bisa ditebak. */
class ResetLinkSent implements SuccessfulPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status = '') {}

    public function toResponse($request)
    {
        return back()->with('status', 'Jika email itu terdaftar pada akun aktif, tautan reset password sudah dikirim. Periksa kotak masuk dan folder spam; tautan berlaku '.config('auth.passwords.users.expire', 60).' menit.');
    }
}
