<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Reset password lewat email (PRD AUTH-04), tombol Login di landing, dan tombol lihat password. */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC = 'Jika email itu terdaftar pada akun aktif';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $role = 'staff'): User
    {
        return User::where('email', "{$role}@aryarental.test")->firstOrFail();
    }

    /** Minta tautan dan ambil token dari email yang "terkirim". */
    private function requestToken(User $user): string
    {
        $token = null;
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        return $token;
    }

    public function test_halaman_lupa_dan_reset_password_terbuka_dan_login_punya_tautannya(): void
    {
        $this->get('/login')->assertOk()->assertSee('Lupa password?')->assertSee(route('password.request'), false);
        $this->get('/forgot-password')->assertOk()->assertSee('Kirim Tautan Reset');
        $this->get('/reset-password/abc?email=staff@aryarental.test')->assertOk()->assertSee('Buat Password Baru')->assertSee('value="abc"', false);
    }

    public function test_email_terdaftar_menerima_tautan_berbahasa_indonesia(): void
    {
        Notification::fake();
        $user = $this->user();
        $token = $this->requestToken($user);

        $mail = (new ResetPassword($token))->toMail($user);
        $this->assertSame('Atur ulang password '.config('app.name'), $mail->subject);
        $this->assertSame(route('password.reset', ['token' => $token, 'email' => $user->email]), $mail->actionUrl);
        $this->assertSame('Atur Ulang Password', $mail->actionText);
        $this->assertStringContainsString('60 menit', implode(' ', $mail->outroLines));
    }

    public function test_jawaban_sama_untuk_email_tidak_dikenal_dan_tidak_ada_email_terkirim(): void
    {
        Notification::fake();
        $known = $this->post('/forgot-password', ['email' => 'staff@aryarental.test'])->getSession()->get('status');
        $this->flushSession();
        $unknown = $this->post('/forgot-password', ['email' => 'tidakada@contoh.test'])->getSession()->get('status');

        $this->assertStringStartsWith(self::GENERIC, $known);
        $this->assertSame($known, $unknown);
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_akun_nonaktif_tidak_dikirimi_tautan_dan_tidak_bisa_reset(): void
    {
        Notification::fake();
        $user = $this->user('driver');
        $user->update(['is_active' => false]);

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertNothingSent();

        // Token yang sudah terlanjur ada pun tidak boleh dipakai.
        $token = app('auth.password.broker')->createToken($user);
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_alur_lengkap_password_berganti_token_sekali_pakai_dan_tercatat(): void
    {
        Notification::fake();
        $user = $this->user();
        $token = $this->requestToken($user);

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1'])
            ->assertRedirect('/login')->assertSessionHas('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');

        $this->assertTrue(Hash::check('password-baru-1', $user->fresh()->password));
        $this->assertNotSame('password-baru-1', $user->fresh()->getRawOriginal('password'));

        // Token tidak bisa dipakai dua kali.
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'password-lain-22', 'password_confirmation' => 'password-lain-22'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password-baru-1', $user->fresh()->password));

        // Password lama ditolak, yang baru diterima.
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors();
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password-baru-1']);
        $this->assertAuthenticatedAs($user);

        // Tercatat di log tanpa menyimpan password.
        $log = ActivityLog::where('action', 'auth.password_reset')->first();
        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertStringNotContainsString('password-baru-1', ActivityLog::pluck('description')->implode(' '));
    }

    public function test_input_salah_ditolak_dan_tautan_tetap_berlaku(): void
    {
        Notification::fake();
        $user = $this->user();
        $token = $this->requestToken($user);
        $body = ['token' => $token, 'email' => $user->email];

        $this->post('/reset-password', $body + ['password' => 'pendek', 'password_confirmation' => 'pendek'])->assertSessionHasErrors('password');
        $this->post('/reset-password', $body + ['password' => 'password-baru-1', 'password_confirmation' => 'beda-sekali-2'])->assertSessionHasErrors('password');
        $this->post('/reset-password', ['token' => 'salah', 'email' => $user->email, 'password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1'])->assertSessionHasErrors('email');
        $this->post('/reset-password', ['token' => $token, 'email' => 'lain@aryarental.test', 'password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1'])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        // Setelah semua salah tadi, tautan yang sah masih bisa dipakai (pembatas per menit direset dulu).
        $this->app['cache']->flush();
        $this->post('/reset-password', $body + ['password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1'])->assertRedirect('/login');
    }

    public function test_tautan_kedaluwarsa_setelah_60_menit(): void
    {
        Notification::fake();
        $user = $this->user();
        $token = $this->requestToken($user);

        $this->travelTo(Carbon::now()->addMinutes(61));
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_reset_mengeluarkan_sesi_lama_akun_itu_saja(): void
    {
        Notification::fake();
        config(['session.driver' => 'database']);
        $user = $this->user();
        $other = $this->user('owner');
        foreach ([[$user->id, 'a'], [$user->id, 'b'], [$other->id, 'c']] as [$uid, $id]) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $uid, 'ip_address' => '127.0.0.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);
        }

        $token = $this->requestToken($user);
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1'])->assertRedirect('/login');

        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
    }

    public function test_permintaan_berulang_dibatasi(): void
    {
        Notification::fake();
        $user = $this->user();

        // Per akun: satu email per 60 detik, walau diminta berkali-kali.
        $this->post('/forgot-password', ['email' => $user->email]);
        $this->post('/forgot-password', ['email' => $user->email]);
        Notification::assertSentTimes(ResetPassword::class, 1);

        // Per IP: maksimal 5 permintaan per menit, selebihnya 429.
        for ($i = 0; $i < 3; $i++) {
            $this->post('/forgot-password', ['email' => "x{$i}@contoh.test"]);
        }
        $this->post('/forgot-password', ['email' => 'y@contoh.test'])->assertStatus(429);
    }

    public function test_pengguna_yang_sudah_login_tidak_diberi_form_lupa_password(): void
    {
        $this->actingAs($this->user())->get('/forgot-password')->assertRedirect();
    }

    public function test_tombol_login_di_pojok_landing_menggantikan_tiga_ikon(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('class="social"', false)
            ->assertSee('class="topbar"', false)
            ->assertSee('top-login', false)
            ->assertSee('Login');

        $html = $this->get('/')->getContent();
        $this->assertMatchesRegularExpression('#<a class="top-login" href="[^"]*/dashboard"#', $html);

        // Sudah login: tulisannya jadi Dashboard dan tetap menuju /dashboard.
        $this->actingAs($this->user('admin'))->get('/')->assertSee('top-login', false)->assertSee('Dashboard');
    }

    public function test_tombol_lihat_password_dipasang_di_semua_halaman_berisi_password(): void
    {
        $this->get('/login')->assertSee('js/password-toggle.js', false);
        $this->get('/reset-password/abc?email=a@b.c')->assertSee('js/password-toggle.js', false);
        $this->actingAs($this->user('admin'))->get(route('admin.users.create'))->assertOk()->assertSee('type="password"', false)->assertSee('js/password-toggle.js', false);

        $js = file_get_contents(public_path('js/password-toggle.js'));
        $this->assertStringContainsString("input[type=\"password\"]", $js);
    }

    public function test_semua_view_dengan_input_password_memuat_skrip_tombol(): void
    {
        foreach (glob(resource_path('views/{,*/,*/*/,*/*/*/}*.blade.php'), GLOB_BRACE) as $file) {
            $src = file_get_contents($file);
            if (! str_contains($src, 'type="password"')) {
                continue;
            }
            $page = str_contains($src, 'x-layouts.panel') || str_contains($src, '<x-layouts.panel') || str_contains($src, 'layouts.panel');
            $this->assertTrue($page || str_contains($src, 'password-toggle.js'), basename($file).' punya input password tanpa tombol lihat password');
        }
    }

    public function test_email_yang_dirender_tidak_memuat_teks_inggris_bawaan(): void
    {
        $user = $this->user();
        // Saat dikirim, notifikasi diberi locale 'id' (lihat User::sendPasswordResetNotification); di sini kita meniru itu.
        Notification::fake();
        $this->post('/forgot-password', ['email' => $user->email]);
        Notification::assertSentTo($user, ResetPassword::class, fn ($n) => $n->locale === 'id');

        app()->setLocale('id');
        $html = (string) (new ResetPassword('tokenku'))->toMail($user)->render();

        $this->assertStringContainsString('Atur Ulang Password', $html);
        $this->assertStringContainsString('Salam', $html);
        $this->assertStringContainsString('tidak bisa diklik', $html);
        $this->assertStringNotContainsString('having trouble', $html);
        $this->assertStringNotContainsString('Regards', $html);
    }

    public function test_fitur_otomatis_tersembunyi_bila_email_belum_diatur(): void
    {
        $this->assertTrue(config('arya.password_reset'), 'phpunit.xml memakai MAIL_MAILER=array, jadi aktif');

        $old = [$_ENV['MAIL_MAILER'] ?? null, $_SERVER['MAIL_MAILER'] ?? null];
        try {
            foreach (['log', 'smtp'] as $mailer) {
                putenv("MAIL_MAILER={$mailer}");
                $_ENV['MAIL_MAILER'] = $_SERVER['MAIL_MAILER'] = $mailer;
                $this->refreshApplication();

                $this->assertSame($mailer !== 'log', config('arya.password_reset'), "mailer {$mailer}");
                $login = $this->get('/login')->assertOk();
                if ($mailer === 'log') {
                    $login->assertDontSee('Lupa password?');
                    $this->get('/forgot-password')->assertNotFound();
                    $this->post('/forgot-password', ['email' => 'staff@aryarental.test'])->assertStatus(404);
                } else {
                    $login->assertSee('Lupa password?');
                }
            }
        } finally {
            putenv('MAIL_MAILER=array');
            $_ENV['MAIL_MAILER'] = $old[0] ?? 'array';
            $_SERVER['MAIL_MAILER'] = $old[1] ?? 'array';
            $this->refreshApplication();
        }
    }
}
