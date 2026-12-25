<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_admin_pertama_di_database_kosong_lalu_bisa_login(): void
    {
        $this->artisan('arya:buat-admin', ['email' => 'Pemilik@Arya.test', '--name' => 'Pak Arya', '--password' => 'rahasia-panjang-1'])
            ->expectsOutputToContain('dibuat')->assertSuccessful();

        $user = User::where('email', 'pemilik@arya.test')->firstOrFail();
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue($user->can('users.manage'));
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('rahasia-panjang-1', $user->password));
        $this->assertNotSame('rahasia-panjang-1', $user->getRawOriginal('password'));

        $this->post('/login', ['email' => 'pemilik@arya.test', 'password' => 'rahasia-panjang-1']);
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_password_pendek_atau_email_salah_ditolak(): void
    {
        $this->artisan('arya:buat-admin', ['email' => 'a@arya.test', '--password' => 'pendek'])->assertFailed();
        $this->artisan('arya:buat-admin', ['email' => 'bukan-email', '--password' => 'rahasia-panjang-1'])->assertFailed();
        $this->assertSame(0, User::count());
    }

    public function test_akun_yang_sudah_ada_diatur_ulang_hanya_setelah_konfirmasi(): void
    {
        $this->artisan('arya:buat-admin', ['email' => 'a@arya.test', '--password' => 'rahasia-panjang-1'])->assertSuccessful();

        $this->artisan('arya:buat-admin', ['email' => 'a@arya.test', '--password' => 'password-baru-22'])
            ->expectsConfirmation('Akun a@arya.test sudah ada. Atur ulang password dan jadikan Admin?', 'no')->assertSuccessful();
        $this->assertTrue(Hash::check('rahasia-panjang-1', User::first()->password));

        $this->artisan('arya:buat-admin', ['email' => 'a@arya.test', '--password' => 'password-baru-22'])
            ->expectsConfirmation('Akun a@arya.test sudah ada. Atur ulang password dan jadikan Admin?', 'yes')->assertSuccessful();
        $this->assertTrue(Hash::check('password-baru-22', User::first()->password));
        $this->assertSame(1, User::count());
    }
}
