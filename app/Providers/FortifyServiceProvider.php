<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Hanya login dan logout: tanpa registrasi publik, 2FA, atau passkey.
        config([
            'fortify.features' => [],
            'fortify.home' => '/dashboard',
        ]);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));

        // Akun nonaktif tidak boleh masuk.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->input('email'))->first();

            if ($user && $user->is_active && Hash::check($request->input('password'), $user->password)) {
                return $user;
            }

            return null;
        });

        // Maksimal 5 percobaan login per menit untuk tiap email + IP.
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower($request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });
    }
}
