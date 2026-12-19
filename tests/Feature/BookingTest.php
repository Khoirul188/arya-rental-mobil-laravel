<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        // Pembatas percobaan diuji sendiri di test_pembatas_percobaan.
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function mobil(): Car
    {
        return Car::where('slug', 'toyota-avanza-g')->firstOrFail();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@aryarental.test')->firstOrFail();
    }

    private function isian(array $ubah = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'phone' => '+62 812-3456-7890',
            'address' => 'Gondangmanis, Kudus',
            'rental_type' => 'self_drive',
            'start_at' => now()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'end_at' => now()->addDays(5)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'pickup_location' => 'Garasi',
            'return_location' => 'Garasi',
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 100, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.png', 100, 'image/png'),
        ], $ubah);
    }

    private function pesan(array $ubah = []): Booking
    {
        $this->post('/armada/toyota-avanza-g/pesan', $this->isian($ubah))->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    public function test_pelanggan_memesan_tanpa_login(): void
    {
        $this->post('/armada/toyota-avanza-g/pesan', $this->isian())->assertRedirect('/pemesanan/berhasil');

        $booking = Booking::firstOrFail();
        $this->assertMatchesRegularExpression('/^AR-[A-HJ-NP-Z2-9]{8}$/', $booking->booking_code);
        $this->assertSame(BookingStatus::Pending, $booking->booking_status);
        $this->assertSame('081234567890', $booking->customer->phone);
        // 2 hari 1 jam dibulatkan menjadi 3 hari.
        $this->assertSame(3, (int) $booking->total_days);
        $this->assertSame(1050000, (int) $booking->total_price);
        $this->assertSame(1, $booking->statusHistories()->count());

        $this->get('/pemesanan/berhasil')->assertOk()->assertSee($booking->booking_code)->assertDontSee('Gondangmanis, Kudus<', false);
    }

    public function test_biaya_sopir_disalin_dan_tidak_berubah(): void
    {
        $booking = $this->pesan(['rental_type' => 'with_driver']);

        $this->assertSame(450000, (int) $booking->driver_fee_total);
        $this->assertSame(1500000, (int) $booking->total_price);

        $this->mobil()->update(['price_per_day' => 999000]);
        $this->assertSame(1500000, (int) $booking->refresh()->total_price);
    }

    public function test_isian_salah_ditolak(): void
    {
        $this->post('/armada/toyota-avanza-g/pesan', $this->isian([
            'name' => '',
            'phone' => 'abc',
            'start_at' => '2020-01-01T09:00',
            'end_at' => '2019-01-01T09:00',
            'website' => 'http://spam.test',
        ]))->assertSessionHasErrors(['name', 'phone', 'start_at', 'end_at', 'website']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_cek_status_wajib_kode_dan_nomor_cocok(): void
    {
        $booking = $this->pesan();

        $this->post('/cek-pemesanan', ['code' => strtolower($booking->booking_code), 'phone' => '6281234567890'])
            ->assertOk()->assertSee('Menunggu konfirmasi')->assertSee('Toyota Avanza G')
            ->assertDontSee('Budi Santoso')->assertDontSee('Gondangmanis, Kudus</b>', false);

        foreach ([['code' => $booking->booking_code, 'phone' => '081111111111'], ['code' => 'AR-SALAH222', 'phone' => '081234567890']] as $data) {
            $this->post('/cek-pemesanan', $data)->assertOk()->assertSee('Data tidak ditemukan')->assertDontSee('Toyota Avanza G');
        }

        $this->post('/cek-pemesanan', ['code' => $booking->booking_code])->assertSessionHasErrors('phone');
    }

    public function test_admin_menyetujui_dan_jadwal_bentrok_ditolak(): void
    {
        $first = $this->pesan();
        $second = $this->pesan(['name' => 'Rina', 'phone' => '085678901234']);
        $this->actingAs($this->admin());

        $this->get('/admin/pemesanan')->assertOk()->assertSee($first->booking_code);
        $this->get("/admin/pemesanan/{$first->id}")->assertOk()->assertSee($second->booking_code)->assertSee('wa.me/6281234567890');

        $this->post("/admin/pemesanan/{$first->id}/setujui")->assertSessionHasNoErrors();
        $first->refresh();
        $this->assertSame(BookingStatus::Approved, $first->booking_status);
        $this->assertSame($this->admin()->id, $first->approved_by);

        $this->post("/admin/pemesanan/{$second->id}/setujui")->assertSessionHasErrors('booking');
        $this->assertSame(BookingStatus::Pending, $second->refresh()->booking_status);

        // Sudah diproses: tidak bisa disetujui atau ditolak lagi.
        $this->post("/admin/pemesanan/{$first->id}/tolak", ['reason' => 'x'])->assertSessionHasErrors('booking');
    }

    public function test_jadwal_yang_disetujui_hilang_dari_pencarian(): void
    {
        $booking = $this->pesan();
        $query = '?mulai='.$booking->start_at->format('Y-m-d\TH:i').'&selesai='.$booking->end_at->format('Y-m-d\TH:i');

        // Masih pending: belum menahan jadwal.
        $this->get('/armada'.$query)->assertSee('Toyota Avanza G');

        $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/setujui");

        $this->get('/armada'.$query)->assertDontSee('Toyota Avanza G')->assertSee('5 armada tersedia');
        $this->get('/armada/toyota-avanza-g'.$query)->assertSee('sudah terpakai');
        $this->post('/armada/toyota-avanza-g/pesan', $this->isian(['phone' => '085678901234']))->assertSessionHasErrors('start_at');

        // Ada jeda cuci dan cek 60 menit: mulai tepat saat sewa sebelumnya selesai belum boleh.
        $this->assertFalse($this->mobil()->isAvailableBetween($booking->end_at, $booking->end_at->copy()->addDay()));
        $this->assertTrue($this->mobil()->isAvailableBetween($booking->end_at->copy()->addMinutes(60), $booking->end_at->copy()->addDay()));
    }

    public function test_tolak_dan_batalkan_wajib_alasan(): void
    {
        $booking = $this->pesan();
        $this->actingAs($this->admin());

        $this->post("/admin/pemesanan/{$booking->id}/tolak")->assertSessionHasErrors('reason');
        $this->post("/admin/pemesanan/{$booking->id}/tolak", ['reason' => 'Mobil dipakai keluarga'])->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Rejected, $booking->refresh()->booking_status);

        $this->post('/cek-pemesanan', ['code' => $booking->booking_code, 'phone' => '081234567890'])
            ->assertSee('Ditolak')->assertSee('Mobil dipakai keluarga');

        // Pemesanan yang dibatalkan melepaskan jadwalnya.
        $next = $this->pesan(['phone' => '085678901234']);
        $this->post("/admin/pemesanan/{$next->id}/setujui");
        $this->post("/admin/pemesanan/{$next->id}/batalkan", ['reason' => 'Permintaan pelanggan']);
        $this->assertSame(BookingStatus::Cancelled, $next->refresh()->booking_status);
        $this->assertTrue($this->mobil()->isAvailableBetween($next->start_at, $next->end_at));
    }

    public function test_mobil_perawatan_tidak_bisa_dipesan_atau_disetujui(): void
    {
        $booking = $this->pesan();
        $this->mobil()->update(['status' => 'maintenance']);

        $this->post('/armada/toyota-avanza-g/pesan', $this->isian())->assertNotFound();
        $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasErrors('booking');
    }

    public function test_batas_pengajuan_menunggu_per_nomor(): void
    {
        foreach (range(1, 3) as $i) {
            $this->pesan();
        }

        $this->post('/armada/toyota-avanza-g/pesan', $this->isian())->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('bookings', 3);
    }

    public function test_pelanggan_dan_peran_lain_tidak_bisa_menyetujui(): void
    {
        $booking = $this->pesan();

        $this->post("/admin/pemesanan/{$booking->id}/setujui")->assertRedirect('/login');

        foreach (['staff', 'driver', 'owner'] as $role) {
            $this->actingAs(User::where('email', $role.'@aryarental.test')->firstOrFail())
                ->post("/admin/pemesanan/{$booking->id}/setujui")->assertForbidden();
        }

        $this->assertSame(BookingStatus::Pending, $booking->refresh()->booking_status);
    }

    public function test_pembatas_percobaan(): void
    {
        $this->withMiddleware(ThrottleRequests::class);

        foreach (range(1, 10) as $i) {
            $this->post('/cek-pemesanan', ['code' => 'AR-XXXXXXXX', 'phone' => '081234567890'])->assertOk();
        }

        $this->post('/cek-pemesanan', ['code' => 'AR-XXXXXXXX', 'phone' => '081234567890'])->assertStatus(429);
    }

    public function test_lepas_kunci_wajib_foto_ktp_dan_sim(): void
    {
        foreach ([['ktp' => null], ['sim' => null], ['ktp' => UploadedFile::fake()->create('ktp.php', 10, 'application/x-php')],
            ['sim' => UploadedFile::fake()->create('sim.jpg', 5000, 'image/jpeg')]] as $ubah) {
            $this->post('/armada/toyota-avanza-g/pesan', $this->isian($ubah))->assertSessionHasErrors(array_key_first($ubah));
        }

        $this->assertDatabaseCount('bookings', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_dokumen_disimpan_privat_dan_hanya_admin_yang_bisa_melihat(): void
    {
        $booking = $this->pesan();
        $other = $this->pesan(['phone' => '085678901234']);
        $document = $booking->documents()->where('document_type', 'ktp')->firstOrFail();

        $this->assertSame(['ktp', 'sim'], $booking->documents()->pluck('document_type')->sort()->values()->all());
        Storage::disk('local')->assertExists($document->file_path);

        $url = "/admin/pemesanan/{$booking->id}/dokumen/{$document->id}";
        $this->get($url)->assertRedirect('/login');

        $this->actingAs($this->admin());
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get("/admin/pemesanan/{$booking->id}")->assertOk()->assertSee($url);
        // Dokumen milik pemesanan lain tidak bisa diambil lewat URL pemesanan ini.
        $this->get("/admin/pemesanan/{$other->id}/dokumen/{$document->id}")->assertNotFound();

        $this->actingAs(User::create(['name' => 'Tamu', 'email' => 'tamu@example.test', 'password' => 'rahasia-123', 'is_active' => true]))->get($url)->assertForbidden();
    }

    public function test_persetujuan_lepas_kunci_butuh_dokumen(): void
    {
        $lengkap = $this->pesan();
        $kurang = $this->pesan(['phone' => '085678901234', 'start_at' => now()->addDays(20)->format('Y-m-d\TH:i'), 'end_at' => now()->addDays(21)->format('Y-m-d\TH:i')]);
        $kurang->documents()->where('document_type', 'sim')->delete();
        $this->actingAs($this->admin());

        $this->post("/admin/pemesanan/{$kurang->id}/setujui")->assertSessionHasErrors('booking');
        $this->assertSame(BookingStatus::Pending, $kurang->refresh()->booking_status);

        $this->post("/admin/pemesanan/{$lengkap->id}/setujui")->assertSessionHasNoErrors();
        $this->assertSame(['verified', 'verified'], $lengkap->documents()->pluck('verification_status')->all());
    }

    public function test_dengan_sopir_tidak_perlu_dokumen(): void
    {
        $booking = $this->pesan(['rental_type' => 'with_driver', 'ktp' => null, 'sim' => null]);

        $this->assertSame(0, $booking->documents()->count());
        $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
    }
}
