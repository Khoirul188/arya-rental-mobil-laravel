<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TimeRulesTest extends TestCase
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

    private function admin(): User
    {
        return User::where('email', 'admin@aryarental.test')->firstOrFail();
    }

    private function pesan(string $type, string $start, string $end, string $slug = 'toyota-avanza-g')
    {
        return $this->post("/armada/{$slug}/pesan", [
            'name' => 'Budi', 'phone' => '081234567890', 'address' => 'Kudus', 'rental_type' => $type,
            'start_at' => $start, 'end_at' => $end, 'pickup_location' => 'Terminal', 'return_location' => 'Garasi',
        ] + ($type === 'self_drive' ? [
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ] : []));
    }

    public function test_pesanan_harus_minimal_dua_jam_sebelum_mulai(): void
    {
        $this->pesan('with_driver', '2027-01-10T09:30', '2027-01-11T09:30')->assertSessionHasErrors('start_at');
        $this->pesan('with_driver', '2027-01-10T10:00', '2027-01-11T10:00')->assertSessionHasNoErrors();
    }

    public function test_durasi_minimal_menurut_jenis_layanan(): void
    {
        // 2 menit, seperti di tangkapan layar.
        $this->pesan('with_driver', '2027-01-10T12:00', '2027-01-10T12:02')->assertSessionHasErrors('end_at');
        $this->pesan('with_driver', '2027-01-10T12:00', '2027-01-10T23:00')->assertSessionHasErrors('end_at');
        $this->pesan('with_driver', '2027-01-10T12:00', '2027-01-11T00:00')->assertSessionHasNoErrors();
        $this->pesan('self_drive', '2027-01-10T12:00', '2027-01-11T00:00', 'honda-hr-v')->assertSessionHasErrors('end_at');
        $this->pesan('self_drive', '2027-01-10T12:00', '2027-01-11T12:00', 'honda-hr-v')->assertSessionHasNoErrors();
    }

    public function test_nama_lokasi_mengikuti_jenis_layanan(): void
    {
        $this->pesan('with_driver', '2027-01-10T12:00', '2027-01-10T12:02')->assertSessionHasErrors('end_at');
        $this->post('/armada/toyota-avanza-g/pesan', ['rental_type' => 'with_driver'])
            ->assertSessionHasErrors(['pickup_location' => 'Lokasi penjemputan wajib diisi.', 'return_location' => 'Lokasi tujuan wajib diisi.']);
    }

    public function test_admin_telat_sedikit_masih_bisa_menyetujui_dan_batas_bayar_tidak_mepet(): void
    {
        $this->pesan('with_driver', '2027-01-10T10:00', '2027-01-11T10:00')->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();

        // 30 menit setelah jadwal mulai: masih dalam toleransi.
        $this->travelTo(Carbon::parse('2027-01-10 10:30'));
        $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
        $due = $booking->refresh()->payment_due_at;
        $this->assertSame('2027-01-10 11:00', $due->format('Y-m-d H:i'));

        // Lewat toleransi (60 menit): ditolak.
        $second = $this->pesan('with_driver', '2027-01-12T10:00', '2027-01-13T10:00', 'honda-hr-v');
        $late = Booking::latest('id')->firstOrFail();
        $this->travelTo(Carbon::parse('2027-01-12 11:30'));
        $this->post("/admin/pemesanan/{$late->id}/setujui")->assertSessionHasErrors('booking');
    }

    public function test_jeda_antar_sewa_menahan_mobil(): void
    {
        $this->pesan('with_driver', '2027-01-10T12:00', '2027-01-11T12:00')->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->post('/admin/pemesanan/'.Booking::firstOrFail()->id.'/setujui')->assertSessionHasNoErrors();

        $this->pesan('with_driver', '2027-01-11T12:30', '2027-01-12T12:30')->assertSessionHasErrors('start_at');
        $this->pesan('with_driver', '2027-01-11T13:00', '2027-01-12T13:00')->assertSessionHasNoErrors();
    }

    public function test_catat_pembayaran_dengan_pilihan_nominal(): void
    {
        $this->pesan('with_driver', '2027-01-12T10:00', '2027-01-13T10:00')->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/setujui");
        $url = "/admin/pemesanan/{$booking->id}/pembayaran";
        $dp = \App\Services\PaymentService::summary($booking)['dp'];

        // Total 350.000 + 150.000 = 500.000; DP 30% = 150.000
        $this->assertSame(150000, $dp);
        $this->get("/admin/pemesanan/{$booking->id}")->assertSee('DP Rp150.000', false)->assertSee('Bayar penuh Rp500.000', false);

        // Nominal lain di luar ketentuan wajib bercatatan.
        $this->post($url, ['choice' => 'custom', 'amount' => 100000, 'method' => 'cash'])->assertSessionHasErrors('note');
        $this->post($url, ['choice' => 'custom', 'amount' => 100000, 'method' => 'cash', 'note' => 'Nego via WA'])->assertSessionHasNoErrors();
        $this->assertSame(100000, $booking->payments()->first()->amount);

        // Setelah ada uang masuk, pilihannya pelunasan sisa.
        $this->get("/admin/pemesanan/{$booking->id}")->assertSee('Pelunasan Rp400.000', false)->assertDontSee('DP Rp150.000', false);
        $this->post($url, ['choice' => 'dp', 'method' => 'cash'])->assertSessionHasErrors('payment');
        $this->post($url, ['choice' => 'full', 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertSame(0, \App\Services\PaymentService::summary($booking)['remaining']);
    }

    public function test_pilihan_dp_dan_bayar_penuh_dihitung_server(): void
    {
        $this->pesan('with_driver', '2027-01-12T10:00', '2027-01-13T10:00')->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/setujui");
        $url = "/admin/pemesanan/{$booking->id}/pembayaran";

        // Nominal yang dikirim diabaikan jika memilih DP.
        $this->post($url, ['choice' => 'dp', 'amount' => 1, 'method' => 'cash'])->assertSessionHasNoErrors();
        $payment = $booking->payments()->first();
        $this->assertSame([150000, 'down_payment'], [$payment->amount, $payment->payment_type->value]);
    }
}
