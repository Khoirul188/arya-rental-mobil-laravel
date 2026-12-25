<?php

namespace App\Actions\Fortify;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

/** Menyimpan password baru setelah tautan reset dari email terbukti sah (token dicek oleh broker sebelum ini dipanggil). */
class ResetUserPassword implements ResetsUserPasswords
{
    public function reset($user, array $input): void
    {
        // Akun nonaktif tidak boleh dipulihkan lewat email; Admin yang mengaktifkannya dulu.
        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'Akun ini tidak aktif. Hubungi Admin.']);
        }

        Validator::make($input, [
            'password' => ['required', 'string', 'confirmed', Password::min(8)->max(100)],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password maksimal 100 karakter.',
        ])->validate();

        $user->forceFill(['password' => Hash::make($input['password'])])->save();

        // Keluarkan semua sesi lama akun ini (jika sesi disimpan di database): bila password dicuri, penyerang ikut keluar.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        }
    }
}
