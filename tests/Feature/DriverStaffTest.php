<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Models\Booking;
use App\Models\DriverAssignment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriverStaffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2027-01-10 08:00'));
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@aryarental.test")->firstOrFail();
    }

    /** Akun lewat menu Pengguna, sama seperti yang dilakukan Admin. */
    private function account(array $change = []): array
    {
        return $change + [
            'name' => 'Joko', 'email' => 'joko@aryarental.test', 'phone' => '0812 0000 1111', 'password' => 'rahasia123',
            'role' => 'driver', 'is_active' => 1, 'license_number' => 'SIM-JOKO', 'license_expires_at' => '2029-01-01',
            'driver_status' => 'active',
        ];
    }

    private function driver(string $name = 'joko', array $change = []): User
    {
        $this->actingAs($this->user('admin'))->post('/admin/pengguna', $this->account($change + [
            'name' => ucfirst($name), 'email' => "{$name}@aryarental.test", 'license_number' => "SIM-{$name}",
        ]))->assertSessionHasNoErrors();

        return User::where('email', "{$name}@aryarental.test")->firstOrFail();
    }

    private function booking(string $slug = 'toyota-avanza-g', string $start = '2027-01-12 09:00', string $end = '2027-01-14 09:00', string $type = 'with_driver'): Booking
    {
        $this->post('/logout');
        $this->post("/armada/{$slug}/pesan", [
            'name' => 'Budi', 'phone' => '081234567890', 'address' => 'Kudus', 'rental_type' => $type,
            'start_at' => str_replace(' ', 'T', $start), 'end_at' => str_replace(' ', 'T', $end),
            'pickup_location' => 'Terminal Jati', 'return_location' => 'Garasi',
        ] + ($type === 'self_drive' ? [
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ] : []))->assertSessionHasNoErrors();
        $booking = Booking::latest('id')->firstOrFail();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();

        return $booking->refresh();
    }

    private function assign(Booking $booking, User $driver)
    {
        return $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/sopir", ['driver_id' => $driver->id]);
    }

    private function pay(Booking $booking): void
    {
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => (int) $booking->total_price, 'method' => 'cash'])
            ->assertSessionHasNoErrors();
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->create('mobil.jpg', 100, 'image/jpeg');
    }

    private function handover(Booking $booking)
    {
        return $this->post("/admin/pemesanan/{$booking->id}/serah-terima", [
            'handover_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10000, 'fuel_level' => 8,
            'documents_checked' => 1, 'photo' => $this->photo(),
        ]);
    }

    public function test_admin_membuat_dan_mengubah_akun(): void
    {
        $driver = $this->driver();
        $this->assertTrue($driver->hasRole('driver'));
        $this->assertSame('081200001111', $driver->phone);
        $this->assertSame('SIM-joko', $driver->driverProfile->license_number);
        $this->get('/admin/pengguna')->assertOk()->assertSee('joko@aryarental.test');
        $this->get("/admin/pengguna/{$driver->id}/edit")->assertOk()->assertSee('SIM-joko');

        // Password kosong saat diubah: password lama tetap.
        $old = $driver->password;
        $this->put("/admin/pengguna/{$driver->id}", $this->account(['email' => $driver->email, 'license_number' => 'SIM-joko', 'password' => '', 'name' => 'Joko S']))
            ->assertSessionHasNoErrors();
        $this->assertSame($old, $driver->refresh()->password);
        $this->assertSame('Joko S', $driver->name);

        $this->post('/admin/pengguna', $this->account(['email' => $driver->email]))->assertSessionHasErrors('email');
        $this->post('/admin/pengguna', $this->account(['license_number' => '']))->assertSessionHasErrors('license_number');

        $admin = $this->user('admin');
        $this->put("/admin/pengguna/{$admin->id}", $this->account(['email' => $admin->email, 'role' => 'staff']))->assertSessionHasErrors('user');
        $this->assertTrue($admin->refresh()->hasRole('admin'));
    }

    public function test_selain_admin_tidak_bisa_mengelola_pengguna_atau_menugaskan(): void
    {
        $driver = $this->driver();
        $booking = $this->booking();

        foreach (['staff', 'driver', 'owner'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/pengguna')->assertForbidden();
            $this->post('/admin/pengguna', $this->account())->assertForbidden();
            $this->post("/admin/pemesanan/{$booking->id}/sopir", ['driver_id' => $driver->id])->assertForbidden();
        }
    }

    public function test_sopir_tidak_bisa_ditugaskan_pada_jadwal_bentrok(): void
    {
        $joko = $this->driver();
        $agus = $this->driver('agus');
        $first = $this->booking();
        $second = $this->booking('toyota-innova-reborn', '2027-01-13 09:00', '2027-01-15 09:00');
        // Mulai tepat saat tugas pertama selesai: tidak bentrok.
        $third = $this->booking('honda-hr-v', '2027-01-14 09:00', '2027-01-15 09:00');

        $this->assign($first, $joko)->assertSessionHasNoErrors();
        $this->assign($first, $joko)->assertSessionHasErrors('driver');
        $this->assign($second, $joko)->assertSessionHasErrors('driver');
        $this->get("/admin/pemesanan/{$second->id}")->assertOk()->assertSee('Agus');
        $this->assign($second, $agus)->assertSessionHasNoErrors();
        $this->assign($third, $joko)->assertSessionHasNoErrors();
        $this->assertSame(3, DriverAssignment::count());
    }

    public function test_sim_habis_nonaktif_dan_lepas_kunci_ditolak(): void
    {
        $expired = $this->driver('lama', ['license_expires_at' => '2027-01-13']);
        $off = $this->driver('libur', ['driver_status' => 'inactive']);
        $joko = $this->driver();
        $booking = $this->booking();

        $this->assign($booking, $expired)->assertSessionHasErrors('driver');
        $this->assign($booking, $off)->assertSessionHasErrors('driver');
        $this->assign($booking, $this->user('staff'))->assertSessionHasErrors('driver');
        $this->assign($this->booking('toyota-innova-reborn', type: 'self_drive'), $joko)->assertSessionHasErrors('driver');
    }

    public function test_alur_sopir_dari_tugas_sampai_selesai(): void
    {
        $joko = $this->driver();
        $agus = $this->driver('agus');
        $booking = $this->booking();
        $this->pay($booking);

        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        // Belum ada sopir: serah terima ditolak.
        $this->actingAs($this->user('admin'))->get('/admin/serah-terima')->assertOk()->assertSee('Butuh sopir (1)');
        $this->handover($booking)->assertSessionHasErrors('rental');

        $this->assign($booking, $joko)->assertSessionHasNoErrors();
        $task = DriverAssignment::firstOrFail();

        // Sopir lain tidak bisa melihat atau mengubahnya.
        $this->actingAs($agus)->get('/driver/dashboard')->assertOk()->assertDontSee($booking->booking_code);
        $this->post("/driver/tugas/{$task->id}/terima")->assertNotFound();

        $this->actingAs($joko)->get('/driver/dashboard')->assertOk()->assertSee($booking->booking_code)->assertSee('081234567890')
            ->assertDontSee('Rp');
        $this->post("/driver/tugas/{$task->id}/mulai")->assertSessionHasErrors('driver');
        $this->post("/driver/tugas/{$task->id}/terima")->assertSessionHasNoErrors();
        // Belum diserahterimakan.
        $this->post("/driver/tugas/{$task->id}/mulai")->assertSessionHasErrors('driver');

        $this->actingAs($this->user('admin'));
        $this->handover($booking)->assertSessionHasNoErrors();
        $this->actingAs($joko)->post("/driver/tugas/{$task->id}/mulai")->assertSessionHasNoErrors();
        $this->assertSame(AssignmentStatus::OnTrip, $task->refresh()->task_status);

        // Lewat jadwal dan belum kembali: sopir belum bisa diberi tugas lain yang sedang berjalan.
        $this->travelTo(Carbon::parse('2027-01-14 12:00'));
        $next = $this->booking('toyota-innova-reborn', '2027-01-14 13:00', '2027-01-15 13:00');
        $this->assign($next, $joko)->assertSessionHasErrors('driver');

        $this->actingAs($joko)->post("/driver/tugas/{$task->id}/selesai")->assertSessionHasNoErrors();
        $this->assertSame(AssignmentStatus::Completed, $task->refresh()->task_status);
        $this->get('/driver/riwayat')->assertOk()->assertSee($booking->booking_code)->assertDontSee('081234567890');
        $this->assign($next, $joko)->assertSessionHasNoErrors();
    }

    public function test_sopir_menolak_lalu_diganti_dan_status_ikut_pemesanan(): void
    {
        $joko = $this->driver();
        $agus = $this->driver('agus');
        $booking = $this->booking();
        $this->assign($booking, $joko);
        $task = DriverAssignment::firstOrFail();

        $this->actingAs($joko)->post("/driver/tugas/{$task->id}/tolak", [])->assertSessionHasErrors('reason');
        $this->post("/driver/tugas/{$task->id}/tolak", ['reason' => 'Ada acara keluarga'])->assertSessionHasNoErrors();
        $this->actingAs($this->user('admin'))->get("/admin/pemesanan/{$booking->id}")->assertSee('Ada acara keluarga');

        $this->assign($booking, $agus)->assertSessionHasNoErrors();
        // Sopir yang masih punya tugas tidak bisa dinonaktifkan.
        $this->put("/admin/pengguna/{$agus->id}", $this->account(['email' => $agus->email, 'license_number' => 'SIM-agus', 'is_active' => 0]))
            ->assertSessionHasErrors('user');

        $this->post("/admin/pemesanan/{$booking->id}/batalkan", ['reason' => 'Pelanggan batal'])->assertSessionHasNoErrors();
        $this->assertSame(AssignmentStatus::Cancelled, DriverAssignment::latest('id')->first()->task_status);
        $this->put("/admin/pengguna/{$agus->id}", $this->account(['email' => $agus->email, 'license_number' => 'SIM-agus', 'is_active' => 0]))
            ->assertSessionHasNoErrors();
        $this->assertFalse($agus->refresh()->is_active);
    }

    public function test_kedaluwarsa_membatalkan_tugas_dan_pengembalian_menyelesaikannya(): void
    {
        $joko = $this->driver();
        $unpaid = $this->booking();
        $paid = $this->booking('toyota-innova-reborn', '2027-01-20 09:00', '2027-01-21 09:00');
        $this->pay($paid);
        $this->assign($unpaid, $joko);
        $this->assign($paid, $joko);

        $this->travelTo(Carbon::parse('2027-01-20 09:00'));
        $this->actingAs($this->user('admin'))->get('/admin/pemesanan')->assertOk();
        $this->assertSame(AssignmentStatus::Cancelled, $unpaid->driverAssignments()->first()->task_status);

        $this->handover($paid)->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$paid->id}/kembali", [
            'return_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10100, 'fuel_level' => 8,
            'condition' => 'good', 'photo' => $this->photo(),
        ])->assertSessionHasNoErrors();
        // Sopir tidak sempat menekan tombol: tetap ditutup oleh pengembalian.
        $this->assertContains($paid->driverAssignments()->first()->task_status, [AssignmentStatus::Completed, AssignmentStatus::Cancelled]);
    }

    public function test_staf_hanya_bisa_yang_diizinkan(): void
    {
        $booking = $this->booking(start: '2027-01-11 09:00', end: '2027-01-13 09:00', type: 'self_drive');
        $this->travelTo(Carbon::parse('2027-01-11 08:00'));
        $staff = $this->user('staff');

        $this->actingAs($staff)->get('/staff/dashboard')->assertOk()->assertSee('Diambil hari ini (1)')->assertSee('Budi');
        $this->get('/admin/pemesanan')->assertOk();
        $this->get("/admin/pemesanan/{$booking->id}")->assertOk()->assertDontSee('Foto KTP')->assertDontSee('Catat Pembayaran');
        $this->get('/admin/serah-terima')->assertOk();
        $this->get('/admin/jadwal')->assertOk()->assertSee('Toyota Avanza');
        $this->get("/admin/pemesanan/{$booking->id}/dokumen/".$booking->documents()->first()->id)->assertForbidden();

        foreach (['/admin/dashboard', '/admin/pembayaran', '/admin/pengaturan', '/admin/mobil', '/admin/pengguna', '/driver/dashboard'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post("/admin/pemesanan/{$booking->id}/batalkan", ['reason' => 'x'])->assertForbidden();
        $this->post("/admin/pemesanan/{$booking->id}/refund", ['amount' => 1, 'method' => 'cash'])->assertForbidden();
        $payment = ['amount' => (int) $booking->total_price, 'method' => 'cash'];
        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", $payment)->assertForbidden();

        // Admin memberi izin mencatat pembayaran.
        $this->actingAs($this->user('admin'))->put("/admin/pengguna/{$staff->id}", [
            'name' => $staff->name, 'email' => $staff->email, 'role' => 'staff', 'is_active' => 1, 'can_record' => 1,
        ])->assertSessionHasNoErrors();
        $this->actingAs($staff->fresh())->post("/admin/pemesanan/{$booking->id}/pembayaran", $payment)->assertSessionHasNoErrors();
        $this->handover($booking)->assertSessionHasNoErrors();
    }

    public function test_dashboard_diarahkan_sesuai_role(): void
    {
        $this->actingAs($this->user('staff'))->get('/dashboard')->assertRedirect('/staff/dashboard');
        $this->actingAs($this->user('driver'))->get('/dashboard')->assertRedirect('/driver/dashboard');
        $this->get('/admin/jadwal')->assertForbidden();
        $this->get('/admin/pemesanan')->assertForbidden();
    }
}
