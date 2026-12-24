<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NoShowTest extends TestCase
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
        return User::where('email', $role.'@aryarental.test')->firstOrFail();
    }

    /** Avanza 2 hari = Rp700.000 (12 Jan 09:00 - 14 Jan 09:00), disetujui, dibayar sebesar $paid. */
    private function booking(int $paid = 700000): Booking
    {
        $this->post('/armada/toyota-avanza-g/pesan', [
            'name' => 'Budi', 'phone' => '081234567890', 'address' => 'Kudus', 'rental_type' => 'self_drive',
            'start_at' => '2027-01-12T09:00', 'end_at' => '2027-01-14T09:00',
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $booking = Booking::latest('id')->firstOrFail();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();

        if ($paid > 0) {
            $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => $paid, 'method' => 'cash'])->assertSessionHasNoErrors();
        }

        return $booking->refresh();
    }

    private function mark(Booking $booking, ?User $as = null, array $data = [])
    {
        return $this->actingAs($as ?? $this->user('staff'))->post("/admin/pemesanan/{$booking->id}/tidak-datang", $data);
    }

    public function test_belum_bisa_ditandai_sebelum_jadwal_mulai(): void
    {
        $booking = $this->booking();

        $this->mark($booking)->assertSessionHasErrors();
        $this->assertSame(BookingStatus::Approved, $booking->refresh()->booking_status);
    }

    public function test_tidak_datang_menahan_dp_membebaskan_jadwal_dan_tercatat(): void
    {
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 11:00'));

        $this->mark($booking, null, ['note' => 'Sudah ditelepon'])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::NoShow, $booking->booking_status);
        $history = $booking->statusHistories()->latest('id')->first();
        $this->assertSame('no_show', $history->new_status);
        $this->assertStringContainsString('DP Rp210.000 tidak dikembalikan', $history->description);
        $this->assertStringContainsString('Sudah ditelepon', $history->description);
        $this->assertDatabaseHas('activity_logs', ['action' => 'booking.no_show']);
        $this->assertDatabaseHas('notifications', ['type' => \App\Notifications\InternalNotice::class]);

        // Jadwal dibebaskan: mobil yang sama bisa dipesan lagi di waktu itu.
        $this->travelTo(Carbon::parse('2027-01-10 08:00'));
        $this->post('/armada/toyota-avanza-g/pesan', [
            'name' => 'Sari', 'phone' => '081200000001', 'address' => 'Kudus', 'rental_type' => 'self_drive',
            'start_at' => '2027-01-12T09:00', 'end_at' => '2027-01-14T09:00',
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
    }

    public function test_dp_tidak_bisa_dikembalikan_tetapi_kelebihan_bisa(): void
    {
        $booking = $this->booking(700000);
        $this->travelTo(Carbon::parse('2027-01-12 11:00'));
        $this->mark($booking)->assertSessionHasNoErrors();

        $admin = $this->user('admin');
        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/refund", ['amount' => 500000, 'method' => 'cash'])->assertSessionHasErrors();
        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/refund", ['amount' => 490000, 'method' => 'cash'])->assertSessionHasNoErrors();

        $this->assertSame(210000, \App\Services\PaymentService::summary($booking->refresh())['net']);
        $this->assertSame(0, \App\Services\PaymentService::refundable($booking));
        $this->actingAs($admin)->get("/admin/pemesanan/{$booking->id}/invoice")->assertOk();
    }

    public function test_pemesanan_yang_sudah_diserahkan_tidak_bisa_ditandai(): void
    {
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 09:30'));
        $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/serah-terima", [
            'handover_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 1000, 'fuel_level' => 8,
            'documents_checked' => 1, 'photo' => UploadedFile::fake()->create('mobil.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        $this->mark($booking)->assertSessionHasErrors();
        $this->assertSame(BookingStatus::Approved, $booking->refresh()->booking_status);
    }

    public function test_tidak_bisa_ditandai_dua_kali_dan_hanya_untuk_yang_disetujui(): void
    {
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 11:00'));
        $this->mark($booking)->assertSessionHasNoErrors();
        $this->mark($booking)->assertSessionHasErrors();
    }

    public function test_peran_lain_tidak_boleh_dan_pelanggan_melihat_statusnya(): void
    {
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 11:00'));

        $this->mark($booking, $this->user('driver'))->assertForbidden();
        $this->mark($booking, $this->user('owner'))->assertForbidden();
        $this->mark($booking, $this->user('admin'))->assertSessionHasNoErrors();

        $this->post('/cek-pemesanan', ['code' => $booking->booking_code, 'phone' => '081234567890'])
            ->assertSee('Tidak datang');
    }

    public function test_tombol_tampil_hanya_setelah_jadwal_lewat(): void
    {
        $booking = $this->booking();
        $staff = $this->user('staff');

        $this->actingAs($staff)->get("/admin/pemesanan/{$booking->id}")->assertDontSee('Tandai Tidak Datang');
        $this->travelTo(Carbon::parse('2027-01-12 11:00'));
        $this->actingAs($staff)->get("/admin/pemesanan/{$booking->id}")->assertSee('Tandai Tidak Datang');
    }
}
