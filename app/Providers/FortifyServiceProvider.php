<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts as FortifyContracts;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Hanya login, logout, dan reset password lewat email: tanpa registrasi publik, 2FA, atau passkey.
        config([
            'fortify.features' => config('arya.password_reset') ? [Features::resetPasswords()] : [],
            'fortify.home' => '/dashboard',
            // Pembatas khusus form lupa/reset password (didefinisikan di boot()).
            'fortify.middleware' => ['web', 'throttle:auth-forms'],
        ]);

        // Jawaban tidak membocorkan apakah sebuah email terdaftar, dan semua teks berbahasa Indonesia.
        $this->app->singleton(FortifyContracts\SuccessfulPasswordResetLinkRequestResponse::class, Responses\ResetLinkSent::class);
        $this->app->singleton(FortifyContracts\FailedPasswordResetLinkRequestResponse::class, Responses\ResetLinkNotSent::class);
        $this->app->singleton(FortifyContracts\PasswordResetResponse::class, Responses\PasswordResetDone::class);
        $this->app->singleton(FortifyContracts\FailedPasswordResetResponse::class, Responses\PasswordResetFailed::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // Email reset password dalam bahasa Indonesia.
        ResetPassword::toMailUsing(function ($user, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]);
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('Atur ulang password '.config('app.name'))
                ->greeting('Halo, '.$user->name.'!')
                ->line('Kami menerima permintaan untuk mengatur ulang password akun Anda.')
                ->action('Atur Ulang Password', $url)
                ->line("Tautan ini berlaku {$minutes} menit dan hanya bisa dipakai sekali.")
                ->line('Jika Anda tidak merasa memintanya, abaikan email ini — password Anda tidak berubah.')
                ->salutation('Salam, '.config('app.name'));
        });

        // Pembatas form lupa/reset password: 5 kali per menit per IP. Halaman lain tidak dibatasi di sini.
        RateLimiter::for('auth-forms', function (Request $request) {
            return $request->isMethod('post') && ($request->routeIs('password.email') || $request->routeIs('password.update'))
                ? Limit::perMinute(5)->by($request->ip())
                : Limit::none();
        });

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
