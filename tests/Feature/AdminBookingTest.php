<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Tahap 10c: pemesanan oleh Admin, perpanjangan sewa, dan jaminan lepas kunci. */
class AdminBookingTest extends TestCase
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

    private function carId(string $slug = 'toyota-avanza-g'): int
    {
        return Car::where('slug', $slug)->value('id');
    }

    /** Form "Pemesanan Baru". Default: lepas kunci, mulai sekarang, 1 hari. */
    private function buat(array $change = [])
    {
        $type = $change['rental_type'] ?? 'self_drive';

        return $this->actingAs($this->user('admin'))->post('/admin/pemesanan/baru', $change + [
            'car_id' => $this->carId(), 'source' => 'walk_in', 'name' => 'Sari', 'phone' => '081299990000', 'address' => 'Jepara',
            'rental_type' => $type, 'start_at' => '2027-01-10T08:00', 'end_at' => '2027-01-11T08:00',
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi', 'approve_now' => 1,
        ] + ($type === 'self_drive' ? [
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ] : []));
    }

    private function pay(Booking $booking, int $amount): void
    {
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => $amount, 'method' => 'cash'])->assertSessionHasNoErrors();
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->create('mobil.jpg', 100, 'image/jpeg');
    }

    private function handover(Booking $booking, array $change = [])
    {
        return $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/serah-terima", $change + [
            'handover_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10000, 'fuel_level' => 8,
            'documents_checked' => 1, 'photo' => $this->photo(),
        ]);
    }

    private function giveBack(Booking $booking)
    {
        return $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/kembali", [
            'return_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10200, 'fuel_level' => 8, 'condition' => 'good', 'photo' => $this->photo(),
        ]);
    }

    public function test_admin_membuat_pemesanan_langsung_disetujui_tanpa_aturan_dua_jam(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/pemesanan/baru')->assertOk()->assertSee('Pemesanan Baru');
        $this->buat()->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $this->assertSame('approved', $booking->booking_status->value);
        $this->assertNotNull($booking->payment_due_at);
        $this->assertSame(350000, (int) $booking->total_price);
        $this->assertSame(2, $booking->documents()->count());
        $this->assertStringContainsString('Dibuat oleh Admin: Datang langsung', $booking->statusHistories()->orderBy('id')->first()->description);
        $this->get("/admin/pemesanan/{$booking->id}")->assertOk()->assertSee('Dibuat oleh Admin');
    }

    public function test_tanpa_centang_setujui_status_menunggu(): void
    {
        $this->buat(['approve_now' => 0, 'source' => 'whatsapp'])->assertSessionHasNoErrors();

        $this->assertSame('pending', Booking::firstOrFail()->booking_status->value);
    }

    public function test_validasi_form_admin(): void
    {
        $this->buat(['start_at' => '2027-01-10T07:00', 'end_at' => '2027-01-11T07:00'])->assertSessionHasErrors('start_at');
        $this->buat(['end_at' => '2027-01-10T20:00'])->assertSessionHasErrors('end_at');
        $this->buat(['rental_type' => 'with_driver', 'end_at' => '2027-01-10T18:00'])->assertSessionHasErrors('end_at');
        $this->buat(['phone' => '123'])->assertSessionHasErrors('phone');
        $this->buat(['source' => 'faks'])->assertSessionHasErrors('source');
        $this->buat(['ktp' => null])->assertSessionHasErrors('ktp');
        $this->assertSame(0, Booking::count());

        $this->buat(['rental_type' => 'with_driver'])->assertSessionHasNoErrors();
        $this->assertSame(1, Booking::count());
    }

    public function test_mobil_bentrok_dan_mobil_nonaktif_ditolak(): void
    {
        $this->buat()->assertSessionHasNoErrors();
        $this->buat(['start_at' => '2027-01-10T20:00', 'end_at' => '2027-01-11T20:00'])->assertSessionHasErrors('start_at');

        Car::where('slug', 'honda-hr-v')->update(['status' => 'maintenance']);
        $this->buat(['car_id' => $this->carId('honda-hr-v')])->assertSessionHasErrors('car_id');
        $this->assertSame(1, Booking::count());
    }

    public function test_hanya_admin_dan_staf_yang_boleh_membuat_atau_memperpanjang(): void
    {
        $this->buat()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();

        foreach (['owner', 'driver'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/pemesanan/baru')->assertForbidden();
            $this->actingAs($this->user($role))->post("/admin/pemesanan/{$booking->id}/perpanjang", ['new_end_at' => '2027-01-12T08:00'])->assertForbidden();
        }
        $this->post('/logout');
        $this->post('/admin/pemesanan/baru', [])->assertRedirect('/login');
    }

    public function test_perpanjangan_menghitung_ulang_harga_dengan_sopir(): void
    {
        $this->buat(['rental_type' => 'with_driver'])->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $daily = (int) $booking->price_per_day + (int) $booking->driver_fee_per_day;
        $this->assertSame($daily, (int) $booking->total_price);

        // Tarif mobil naik: perpanjangan tetap memakai tarif yang tersimpan.
        Car::whereKey($booking->car_id)->update(['price_per_day' => 999000]);

        $this->post("/admin/pemesanan/{$booking->id}/perpanjang", ['new_end_at' => '2027-01-12T09:00'])->assertSessionHasNoErrors();
        $booking->refresh();

        $this->assertSame(3, $booking->total_days); // 49 jam dibulatkan ke atas
        $this->assertSame($daily * 3, (int) $booking->total_price);
        $this->assertSame((int) $booking->driver_fee_per_day * 3, (int) $booking->driver_fee_total);
        $this->assertStringContainsString('Diperpanjang dari', $booking->statusHistories()->latest('id')->first()->description);
    }

    public function test_perpanjangan_ditolak_jika_mobil_dipesan_setelahnya_termasuk_jeda(): void
    {
        $this->buat()->assertSessionHasNoErrors();
        $first = Booking::firstOrFail();
        // Pesanan berikutnya mulai 11 Jan 10:00 (jeda 60 menit dari selesai 11 Jan 08:00 aman).
        $this->buat(['start_at' => '2027-01-11T10:00', 'end_at' => '2027-01-12T10:00', 'phone' => '081211112222'])->assertSessionHasNoErrors();

        // Sampai 11 Jan 09:30 melanggar jeda 60 menit sebelum pesanan berikutnya.
        $this->post("/admin/pemesanan/{$first->id}/perpanjang", ['new_end_at' => '2027-01-11T09:30'])->assertSessionHasErrors('booking');
        $this->post("/admin/pemesanan/{$first->id}/perpanjang", ['new_end_at' => '2027-01-11T08:30'])->assertSessionHasNoErrors();
        $this->assertSame('2027-01-11 08:30', $first->refresh()->end_at->format('Y-m-d H:i'));
    }

    public function test_perpanjangan_ditolak_pada_kondisi_tidak_valid(): void
    {
        $this->buat()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();

        // Jadwal baru tidak lebih akhir, atau format salah.
        $this->post("/admin/pemesanan/{$booking->id}/perpanjang", ['new_end_at' => '2027-01-11T08:00'])->assertSessionHasErrors('booking');
        $this->post("/admin/pemesanan/{$booking->id}/perpanjang", ['new_end_at' => ''])->assertSessionHasErrors('new_end_at');
        // Lebih dari 90 hari.
        $this->post("/admin/pemesanan/{$booking->id}/perpanjang", ['new_end_at' => '2027-06-01T08:00'])->assertSessionHasErrors('booking');

        // Lewat toleransi terlambat setelah mobil diambil.
        $this->pay($booking, 350000);
        $this->handover($booking)->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2027-01-11 10:00'));
        $this->post("/admin/pemesanan/{$booking->id}/perpanjang", ['new_end_at' => '2027-01-12T08:00'])->assertSessionHasErrors('booking');

        // Sudah kembali: tidak bisa diperpanjang.
        $this->giveBack($booking)->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/perpanjang", ['new_end_at' => '2027-01-12T08:00'])->assertSessionHasErrors('booking');
    }

    public function test_perpanjangan_saat_disewa_menambah_tagihan_dan_bisa_diselesaikan(): void
    {
        $this->buat()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->pay($booking, 350000);
        $this->handover($booking)->assertSessionHasNoErrors();

        $this->travelTo(Carbon::parse('2027-01-11 06:00'));
        $this->post("/admin/pemesanan/{$booking->id}/perpanjang", ['new_end_at' => '2027-01-12T08:00'])->assertSessionHasNoErrors();
        $this->assertSame(700000, (int) $booking->refresh()->total_price);

        $this->travelTo(Carbon::parse('2027-01-12 07:00'));
        $this->giveBack($booking)->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasErrors('rental'); // masih kurang 350.000
        $this->pay($booking, 350000);
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasNoErrors();
    }

    public function test_perpanjangan_ditolak_jika_sopir_bentrok(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/pengguna', [
            'name' => 'Joko', 'email' => 'joko@aryarental.test', 'phone' => '0812 0000 1111', 'password' => 'rahasia123',
            'role' => 'driver', 'is_active' => 1, 'license_number' => 'SIM-JOKO', 'license_expires_at' => '2029-01-01', 'driver_status' => 'active',
        ])->assertSessionHasNoErrors();
        $joko = User::where('email', 'joko@aryarental.test')->firstOrFail();

        $this->buat(['rental_type' => 'with_driver'])->assertSessionHasNoErrors();
        $a = Booking::firstOrFail();
        $this->post("/admin/pemesanan/{$a->id}/sopir", ['driver_id' => $joko->id])->assertSessionHasNoErrors();
        // Joko sudah ditugaskan di mobil lain mulai 11 Jan 12:00.
        $this->buat(['rental_type' => 'with_driver', 'car_id' => $this->carId('honda-hr-v'), 'start_at' => '2027-01-11T12:00', 'end_at' => '2027-01-12T12:00', 'phone' => '081233334444'])->assertSessionHasNoErrors();
        $b = Booking::latest('id')->firstOrFail();
        $this->post("/admin/pemesanan/{$b->id}/sopir", ['driver_id' => $joko->id])->assertSessionHasNoErrors();

        $this->post("/admin/pemesanan/{$a->id}/perpanjang", ['new_end_at' => '2027-01-11T14:00'])->assertSessionHasErrors('booking');
        $this->assertSame('2027-01-11 08:00', $a->refresh()->end_at->format('Y-m-d H:i'));
    }

    public function test_jaminan_opsional_secara_bawaan_dan_tercatat(): void
    {
        $this->buat()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->pay($booking, 350000);

        $this->handover($booking, ['guarantee_type' => 'cash'])->assertSessionHasErrors('guarantee_value');
        $this->handover($booking, ['guarantee_type' => 'motorcycle'])->assertSessionHasErrors('guarantee_note');
        $this->handover($booking, ['guarantee_type' => 'cash', 'guarantee_value' => 500000])->assertSessionHasNoErrors();

        $handover = $booking->refresh()->handover;
        $this->assertSame('cash', $handover->guarantee_type);
        $this->assertSame(500000, (int) $handover->guarantee_value);
        $this->get("/admin/pemesanan/{$booking->id}")->assertOk()->assertSee('Uang tunai Rp500.000')->assertSee('Ditahan');
        // Uang jaminan bukan pendapatan: tidak masuk pembayaran.
        $this->assertSame(350000, (int) $booking->payments()->sum('amount'));
    }

    public function test_jaminan_wajib_jika_pengaturan_menyala(): void
    {
        Setting::updateOrCreate(['key' => 'guarantee_required'], ['value' => '1']);
        $this->buat()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->pay($booking, 350000);

        $this->handover($booking)->assertSessionHasErrors('rental');
        $this->handover($booking, ['guarantee_type' => 'none'])->assertSessionHasErrors('rental');
        $this->assertNull($booking->refresh()->handover);
        $this->handover($booking, ['guarantee_type' => 'id_card', 'guarantee_note' => 'KK asli'])->assertSessionHasNoErrors();
    }

    public function test_pemesanan_tidak_selesai_sebelum_jaminan_dikembalikan(): void
    {
        $this->buat()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->pay($booking, 350000);
        $this->handover($booking, ['guarantee_type' => 'motorcycle', 'guarantee_note' => 'K 1234 AB'])->assertSessionHasNoErrors();

        // Mobil belum kembali: jaminan belum bisa dikembalikan.
        $this->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")->assertSessionHasErrors('rental');

        $this->travelTo(Carbon::parse('2027-01-11 07:00'));
        $this->giveBack($booking)->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasErrors('rental');
        $this->get("/admin/pemesanan/{$booking->id}")->assertSee('Jaminan Sudah Dikembalikan');

        // Staf yang berhak mengelola pengembalian boleh mengembalikan jaminan.
        $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")->assertSessionHasErrors('rental'); // sudah dikembalikan
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasNoErrors();
        $this->assertSame('completed', $booking->refresh()->booking_status->value);
    }

    public function test_sewa_dengan_sopir_tidak_memakai_jaminan(): void
    {
        $this->buat(['rental_type' => 'with_driver'])->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        Setting::updateOrCreate(['key' => 'guarantee_required'], ['value' => '1']);
        $this->assertSame('with_driver', $booking->rental_type->value);
        $this->get("/admin/pemesanan/{$booking->id}")->assertOk()->assertDontSee('Nominal jaminan');
    }

    public function test_staf_membuat_dan_memperpanjang_pemesanan(): void
    {
        $staff = $this->user('staff');
        $this->actingAs($staff)->get('/admin/pemesanan')->assertOk()->assertSee('+ Pemesanan Baru');
        $this->actingAs($staff)->get('/admin/pemesanan/baru')->assertOk();

        $this->actingAs($staff)->post('/admin/pemesanan/baru', [
            'car_id' => $this->carId(), 'source' => 'whatsapp', 'name' => 'Tono', 'phone' => '081255556666', 'address' => 'Pati',
            'rental_type' => 'with_driver', 'start_at' => '2027-01-10T09:00', 'end_at' => '2027-01-11T09:00',
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi', 'approve_now' => 1,
        ])->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $this->assertSame('approved', $booking->booking_status->value);
        $this->assertSame($staff->id, $booking->statusHistories()->orderBy('id')->first()->changed_by);

        $this->actingAs($staff)->get("/admin/pemesanan/{$booking->id}")->assertOk()->assertSee('Perpanjang Sewa');
        $this->actingAs($staff)->post("/admin/pemesanan/{$booking->id}/perpanjang", ['new_end_at' => '2027-01-12T09:00'])->assertSessionHasNoErrors();
        $this->assertSame('2027-01-12 09:00', $booking->refresh()->end_at->format('Y-m-d H:i'));
    }

    /** Mobil keluar dengan jaminan tunai Rp500.000, kembali dengan kerusakan $damage. */
    private function sewaDenganJaminanTunai(int $damage): Booking
    {
        $this->buat()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->pay($booking, 350000);
        $this->handover($booking, ['guarantee_type' => 'cash', 'guarantee_value' => 500000])->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2027-01-11 07:00'));
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/kembali", [
            'return_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10200, 'fuel_level' => 8, 'condition' => 'good',
            'damage_fee' => $damage, 'condition_notes' => $damage ? 'Spion pecah' : null, 'photo' => $this->photo(),
        ])->assertSessionHasNoErrors();

        return $booking->refresh();
    }

    public function test_kerusakan_dipotong_otomatis_dari_jaminan_tunai(): void
    {
        $booking = $this->sewaDenganJaminanTunai(200000);
        $this->get("/admin/pemesanan/{$booking->id}")->assertSee('Potong dan Kembalikan Jaminan')->assertSee('uang tunai yang dikembalikan')->assertSee('Rp300.000');
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasErrors('rental');

        $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")
            ->assertSessionHasNoErrors()->assertSessionHas('status');

        $handover = $booking->refresh()->handover;
        $this->assertSame(200000, (int) $handover->guarantee_deducted);
        $this->assertNotNull($handover->guarantee_returned_at);
        $payment = $booking->payments()->where('payment_method', 'guarantee')->firstOrFail();
        $this->assertSame(200000, (int) $payment->amount);
        $this->assertSame('verified', $payment->payment_status->value);
        $this->assertSame(0, \App\Services\PaymentService::summary($booking)['remaining']);
        $this->get("/admin/pemesanan/{$booking->id}")->assertSee('Dipotong Rp200.000, dikembalikan tunai Rp300.000');

        // Tidak bisa dipotong dua kali.
        $this->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")->assertSessionHasErrors('rental');
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasNoErrors();
    }

    public function test_kerusakan_melebihi_jaminan_sisanya_dibayar_pelanggan(): void
    {
        $booking = $this->sewaDenganJaminanTunai(700000);
        $this->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")->assertSessionHasNoErrors();

        $this->assertSame(500000, (int) $booking->refresh()->handover->guarantee_deducted);
        $this->assertSame(200000, \App\Services\PaymentService::summary($booking)['remaining']);
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasErrors('rental');
        $this->pay($booking, 200000);
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasNoErrors();
    }

    public function test_jaminan_tunai_tanpa_biaya_tambahan_dikembalikan_penuh(): void
    {
        $booking = $this->sewaDenganJaminanTunai(0);
        $this->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")->assertSessionHasNoErrors();

        $this->assertSame(0, (int) $booking->refresh()->handover->guarantee_deducted);
        $this->assertSame(0, $booking->payments()->where('payment_method', 'guarantee')->count());
    }

    public function test_jaminan_bukan_tunai_tidak_bisa_dipotong(): void
    {
        $this->buat()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->pay($booking, 350000);
        $this->handover($booking, ['guarantee_type' => 'motorcycle', 'guarantee_note' => 'K 1 AB'])->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2027-01-11 07:00'));
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/kembali", [
            'return_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10200, 'fuel_level' => 8, 'condition' => 'good',
            'damage_fee' => 100000, 'condition_notes' => 'Lecet', 'photo' => $this->photo(),
        ])->assertSessionHasNoErrors();

        $this->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")->assertSessionHasErrors('rental');
        $this->assertSame(0, $booking->payments()->where('payment_method', 'guarantee')->count());
        $this->pay($booking, 100000);
        $this->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")->assertSessionHasNoErrors();
    }

    public function test_metode_potong_jaminan_tidak_bisa_dipilih_manual(): void
    {
        $this->buat()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();

        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 100000, 'method' => 'guarantee'])->assertSessionHasErrors('method');
        $this->assertSame(0, $booking->payments()->count());
    }
}
