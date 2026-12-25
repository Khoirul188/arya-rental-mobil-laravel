<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\FailedPasswordResetResponse;

/** Token salah, kedaluwarsa, atau email tidak cocok. */
class PasswordResetFailed implements FailedPasswordResetResponse
{
    public function __construct(protected string $status = '') {}

    public function toResponse($request)
    {
        return back()->withInput($request->only('email'))->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
    }
}
