<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\PasswordResetResponse;

/** Setelah password berhasil diubah, kembali ke halaman login. */
class PasswordResetDone implements PasswordResetResponse
{
    public function __construct(protected string $status = '') {}

    public function toResponse($request)
    {
        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');
    }
}
