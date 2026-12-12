<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
    }

    private function akun(string $role): User
    {
        return User::where('email', $role.'@aryarental.test')->firstOrFail();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_admin_bisa_login_dan_logout(): void
    {
        $this->get('/login')->assertOk();

        $this->post('/login', ['email' => 'admin@aryarental.test', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $this->get('/dashboard')->assertRedirect('/admin/dashboard');

        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_sopir_tidak_bisa_membuka_halaman_admin(): void
    {
        $this->actingAs($this->akun('driver'))->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->akun('driver'))->get('/driver/dashboard')->assertOk();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->akun('staff')->update(['is_active' => false]);

        $this->post('/login', ['email' => 'staff@aryarental.test', 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_sesi_akun_yang_dinonaktifkan_diputus(): void
    {
        $user = $this->akun('owner');
        $user->update(['is_active' => false]);

        $this->actingAs($user)->get('/owner/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_registrasi_publik_tidak_tersedia(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_permission_sesuai_role(): void
    {
        $this->assertTrue($this->akun('admin')->can('bookings.approve'));
        $this->assertFalse($this->akun('staff')->can('bookings.approve'));
        $this->assertFalse($this->akun('owner')->can('cars.manage'));
    }
}
