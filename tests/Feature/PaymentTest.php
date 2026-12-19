<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        Setting::updateOrCreate(['key' => 'bank_accounts'], ['value' => 'BCA 123456 a.n. Arya Rental']);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@aryarental.test')->firstOrFail();
    }

    /** Avanza 3 hari x 350.000 = 1.050.000, DP 30% = 315.000. */
    private function booking(string $phone = '081234567890', bool $approve = true): Booking
    {
        $this->post('/armada/toyota-avanza-g/pesan', [
            'name' => 'Budi', 'phone' => $phone, 'address' => 'Kudus', 'rental_type' => 'with_driver',
            'start_at' => now()->addDays(5)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'end_at' => now()->addDays(8)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
        ])->assertSessionHasNoErrors();
        $booking = Booking::latest('id')->firstOrFail();
        // Tanpa biaya sopir agar angkanya bulat.
        $booking->update(['total_price' => 1050000]);

        if ($approve) {
            $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
            auth()->logout();
        }

        return $booking->refresh();
    }

    private function upload(Booking $booking, string $type = 'down_payment', ?UploadedFile $file = null)
    {
        return $this->post("/pembayaran/{$booking->access_token}", [
            'type' => $type, 'proof' => $file ?? UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
        ]);
    }

    public function test_persetujuan_mengisi_batas_bayar(): void
    {
        $this->freezeSecond();
        $this->assertTrue($this->booking()->payment_due_at->equalTo(now()->addHours(24)));
    }

    public function test_dp_lalu_pelunasan(): void
    {
        $booking = $this->booking();
        $page = "/pembayaran/{$booking->access_token}";

        $this->get($page)->assertOk()->assertSee('BCA 123456')->assertSee('Rp315.000')->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee('Budi')->assertDontSee('081234567890');
        $this->upload($booking)->assertSessionHasNoErrors()->assertRedirect($page);

        $dp = Payment::firstOrFail();
        $this->assertSame([PaymentType::DownPayment, PaymentStatus::Pending, 315000], [$dp->payment_type, $dp->payment_status, (int) $dp->amount]);
        Storage::disk('local')->assertExists($dp->proof_image);
        // Satu bukti menunggu: tidak bisa mengirim lagi atau mencatat manual.
        $this->upload($booking)->assertSessionHasErrors('payment');
        $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 100000, 'method' => 'cash'])
            ->assertSessionHasErrors('payment');

        $this->get("/admin/pembayaran/{$dp->id}/bukti")->assertOk();
        $this->get('/admin/pembayaran')->assertOk()->assertSee($dp->payment_code);
        $this->get("/admin/pemesanan/{$booking->id}")->assertOk()->assertSee('Rp315.000')->assertSee($booking->access_token);
        $this->post("/admin/pembayaran/{$dp->id}/verifikasi")->assertSessionHasNoErrors();
        $this->post("/admin/pembayaran/{$dp->id}/verifikasi")->assertSessionHasErrors('payment');
        auth()->logout();

        $this->get($page)->assertSee('Rp735.000');
        $this->upload($booking)->assertSessionHasErrors('payment'); // DP tidak berlaku lagi
        $this->upload($booking, 'remaining', UploadedFile::fake()->create('lunas.pdf', 100, 'application/pdf'))->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->post('/admin/pembayaran/'.Payment::latest('id')->value('id').'/verifikasi');

        $this->get("/admin/pemesanan/{$booking->id}")->assertSee('Lunas');
        $this->get("/admin/pemesanan/{$booking->id}/kuitansi")->assertOk()->assertSee('Budi')->assertSee('Rp1.050.000');
        auth()->logout();
        $this->get("{$page}/kuitansi")->assertOk()->assertSee('Lunas');
    }

    public function test_admin_mencatat_tunai_tidak_boleh_lebih_dari_sisa(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->admin());
        $url = "/admin/pemesanan/{$booking->id}/pembayaran";

        $this->post($url, ['amount' => 2000000, 'method' => 'cash'])->assertSessionHasErrors('payment');
        $this->post($url, ['amount' => 500000, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->post($url, ['amount' => 600000, 'method' => 'cash'])->assertSessionHasErrors('payment');
        $this->post($url, ['amount' => 550000, 'method' => 'bank_transfer',
            'proof' => UploadedFile::fake()->create('mutasi.jpg', 100, 'image/jpeg')])->assertSessionHasNoErrors();
        $this->assertSame(1050000, (int) Payment::where('payment_status', 'verified')->sum('amount'));
        $this->get('/admin/dashboard')->assertOk()->assertSee('Rp1.050.000');
    }

    public function test_catat_transfer_wajib_bukti_tunai_tidak(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->admin());
        $url = "/admin/pemesanan/{$booking->id}/pembayaran";

        $this->post($url, ['amount' => 100000, 'method' => 'bank_transfer'])->assertSessionHasErrors('proof');
        $this->post($url, ['amount' => 100000, 'method' => 'bank_transfer',
            'proof' => UploadedFile::fake()->create('x.php', 1, 'application/x-php')])->assertSessionHasErrors('proof');
        // Pencatatan yang ditolak tidak meninggalkan berkas.
        $this->post($url, ['amount' => 9000000, 'method' => 'bank_transfer',
            'proof' => UploadedFile::fake()->create('mutasi.pdf', 10, 'application/pdf')])->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame([], Storage::disk('local')->files('payment-proofs/'.$booking->id));

        $this->post($url, ['amount' => 100000, 'method' => 'bank_transfer',
            'proof' => UploadedFile::fake()->create('mutasi.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists(Payment::firstOrFail()->proof_image);
        $this->post($url, ['amount' => 100000, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertNull(Payment::latest('id')->first()->proof_image);

        // Pengembalian dana lewat transfer juga wajib bukti.
        $this->post("/admin/pemesanan/{$booking->id}/batalkan", ['reason' => 'Batal']);
        $this->post("/admin/pemesanan/{$booking->id}/refund", ['amount' => 100000, 'method' => 'bank_transfer'])->assertSessionHasErrors('proof');
    }

    public function test_bukti_ditolak_dengan_alasan_dan_batas_bayar_diperpanjang(): void
    {
        $booking = $this->booking();
        $this->upload($booking);
        $this->travel(30)->hours(); // Admin baru memeriksa setelah batas awal lewat.
        $this->artisan('bookings:expire')->assertOk();
        $this->assertSame(BookingStatus::Approved, $booking->refresh()->booking_status);

        $payment = Payment::firstOrFail();
        $this->actingAs($this->admin());
        $this->post("/admin/pembayaran/{$payment->id}/tolak")->assertSessionHasErrors('reason');
        $this->post("/admin/pembayaran/{$payment->id}/tolak", ['reason' => 'Foto buram'])->assertSessionHasNoErrors();

        $this->assertTrue($booking->refresh()->payment_due_at->isFuture());
        $this->get("/pembayaran/{$booking->access_token}")->assertSee('Foto buram')->assertSee('Kirim Bukti');
    }

    public function test_lewat_batas_bayar_menjadi_kedaluwarsa_dan_jadwal_bebas(): void
    {
        $unpaid = $this->booking();
        $car = $unpaid->car;
        $this->assertFalse($car->isAvailableBetween($unpaid->start_at, $unpaid->end_at));

        $this->travel(25)->hours();
        $this->artisan('bookings:expire')->expectsOutputToContain('1 pemesanan')->assertOk();

        $this->assertSame(BookingStatus::Expired, $unpaid->refresh()->booking_status);
        $this->assertTrue($car->isAvailableBetween($unpaid->start_at, $unpaid->end_at));
        $this->upload($unpaid)->assertSessionHasErrors('payment');
        $this->actingAs($this->admin())->get("/admin/pemesanan/{$unpaid->id}")->assertSee('Sistem');
    }

    public function test_yang_sudah_membayar_tidak_kedaluwarsa(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 315000, 'method' => 'cash']);
        $this->travel(30)->hours();
        $this->artisan('bookings:expire')->expectsOutputToContain('0 pemesanan')->assertOk();
    }

    public function test_pengembalian_dana_setelah_dibatalkan(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->admin());
        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 315000, 'method' => 'cash']);
        $refund = "/admin/pemesanan/{$booking->id}/refund";

        $this->post($refund, ['amount' => 315000, 'method' => 'cash'])->assertSessionHasErrors('payment');
        $this->post("/admin/pemesanan/{$booking->id}/batalkan", ['reason' => 'Pelanggan batal']);
        $this->get("/admin/pemesanan/{$booking->id}")->assertSee('belum dikembalikan');
        $this->post($refund, ['amount' => 400000, 'method' => 'cash'])->assertSessionHasErrors('payment');
        $this->post($refund, ['amount' => 315000, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->get("/admin/pemesanan/{$booking->id}")->assertDontSee('belum dikembalikan');
    }

    public function test_akses_dibatasi(): void
    {
        $pending = $this->booking('085678901234', approve: false);
        $this->upload($pending, 'full_payment')->assertSessionHasErrors('payment');
        $this->get('/pembayaran/'.str_repeat('a', 64))->assertNotFound();
        $this->get("/pembayaran/{$pending->access_token}/kuitansi")->assertNotFound();
        $this->upload($pending, 'full_payment', UploadedFile::fake()->create('x.php', 1, 'application/x-php'))->assertSessionHasErrors('proof');
        $this->get('/admin/pembayaran')->assertRedirect('/login');

        $staff = User::where('email', 'staff@aryarental.test')->firstOrFail();
        $this->actingAs($staff)->get('/admin/pembayaran')->assertForbidden();
        $this->actingAs($staff)->get('/admin/pengaturan')->assertForbidden();
    }

    public function test_admin_mengubah_pengaturan_pembayaran(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/pengaturan')->assertOk();
        $this->put('/admin/pengaturan', ['whatsapp' => '0812-1111-2222', 'bank_accounts' => 'BRI 9', 'dp_percent' => 50, 'payment_due_hours' => 6,
            'handover_requirement' => 'dp', 'late_tolerance_minutes' => 30, 'late_fee_percent' => 20,
            'min_lead_minutes' => 120, 'min_hours_self_drive' => 24, 'min_hours_with_driver' => 12, 'payment_grace_minutes' => 60, 'early_pickup_minutes' => 120, 'buffer_minutes' => 60, 'guarantee_required' => 0])
            ->assertSessionHasNoErrors();
        $this->assertSame('6281211112222', Setting::where('key', 'whatsapp')->value('value'));
        $this->assertSame('50', Setting::where('key', 'dp_percent')->value('value'));
    }
}
