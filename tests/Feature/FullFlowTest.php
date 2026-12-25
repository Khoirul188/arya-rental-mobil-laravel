<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\RentalService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Alur penuh dari sisi semua peran, dari pengajuan publik sampai laporan Pemilik,
 * ditutup dengan pemeriksaan konsistensi seluruh data (TC-01 sampai TC-14 di PRD bagian 17).
 */
class FullFlowTest extends TestCase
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

    private function file(string $name = 'bukti.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 50, 'image/jpeg');
    }

    private function submit(string $slug, string $type, string $phone, string $start, string $end, array $extra = [])
    {
        return $this->post("/armada/{$slug}/pesan", [
            'name' => 'Budi', 'phone' => $phone, 'address' => 'Kudus', 'rental_type' => $type,
            'start_at' => str_replace(' ', 'T', $start), 'end_at' => str_replace(' ', 'T', $end),
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
        ] + ($type === 'self_drive' ? ['ktp' => $this->file('ktp.jpg'), 'sim' => $this->file('sim.jpg')] : []) + $extra);
    }

    private function handover(Booking $booking, int $odometer, array $extra = [])
    {
        return $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/serah-terima", $extra + [
            'handover_date' => now()->format('Y-m-d\TH:i'), 'odometer' => $odometer, 'fuel_level' => 8,
            'documents_checked' => 1, 'photo' => $this->file('mobil.jpg'),
        ]);
    }

    private function giveBack(Booking $booking, int $odometer, array $extra = [])
    {
        return $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/kembali", $extra + [
            'return_date' => now()->format('Y-m-d\TH:i'), 'odometer' => $odometer, 'fuel_level' => 6,
            'condition' => 'good', 'photo' => $this->file('mobil.jpg'),
        ]);
    }

    /** Dua syarat yang harus selalu benar di seluruh data, apa pun alurnya. */
    private function assertInvariants(): void
    {
        foreach (Booking::with('payments')->get() as $booking) {
            $summary = PaymentService::summary($booking);
            $this->assertGreaterThanOrEqual(0, $summary['remaining'], "Sisa tagihan negatif di {$booking->booking_code}");
            $this->assertSame(
                (int) $booking->total_days * (int) $booking->price_per_day + (int) $booking->driver_fee_total - (int) $booking->discount_amount,
                (int) $booking->total_price,
                "total_price tidak sesuai rumus PRD 9.3 di {$booking->booking_code}",
            );
        }

        $active = Booking::whereIn('booking_status', [BookingStatus::Approved, BookingStatus::Completed])->get();

        foreach ($active as $a) {
            foreach ($active as $b) {
                if ($a->id < $b->id && $a->car_id === $b->car_id) {
                    $this->assertFalse($a->start_at < $b->end_at && $a->end_at > $b->start_at, "Jadwal bentrok {$a->booking_code} dan {$b->booking_code}");
                }
            }
        }
    }

    public function test_lepas_kunci_dari_pengajuan_sampai_laporan(): void
    {
        Promo::create(['code' => 'UJI10', 'title' => 'Uji', 'discount_type' => 'percent', 'discount_value' => 10,
            'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'is_active' => true]);
        Car::where('slug', 'toyota-avanza-g')->update(['odometer' => 20000]);

        // TC-01 dan TC-03: pengunjung membuka halaman lalu mengajukan tanpa login.
        $this->get('/')->assertOk();
        $this->get('/armada/toyota-avanza-g')->assertOk();
        $this->submit('toyota-avanza-g', 'self_drive', '081234567890', '2027-01-12 09:00', '2027-01-14 09:00', ['promo_code' => 'uji10'])
            ->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->assertSame(BookingStatus::Pending, $booking->booking_status);
        $this->assertSame(630000, (int) $booking->total_price);
        $this->assertSame(70000, (int) $booking->discount_amount);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->user('admin')->id]);

        $this->post('/cek-pemesanan', ['code' => $booking->booking_code, 'phone' => '081234567890'])->assertSee('Menunggu konfirmasi');

        // TC-05: Admin menyetujui setelah memeriksa dokumen.
        $admin = $this->user('admin');
        $this->actingAs($admin)->get("/admin/pemesanan/{$booking->id}/dokumen/{$booking->documents()->first()->id}")->assertOk();
        $this->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
        $booking->refresh();
        $this->assertSame(BookingStatus::Approved, $booking->booking_status);

        // TC-08 dan TC-09: pelanggan unggah DP, Admin memverifikasi.
        auth()->logout();
        $this->post("/pembayaran/{$booking->access_token}", ['type' => 'down_payment', 'proof' => $this->file()])->assertSessionHasNoErrors();
        $dp = Payment::firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $dp->payment_status);
        $this->assertSame(0, PaymentService::summary($booking)['paid']);
        $this->actingAs($admin)->post("/admin/pembayaran/{$dp->id}/verifikasi")->assertSessionHasNoErrors();
        $this->assertSame(189000, PaymentService::summary($booking)['paid']);

        auth()->logout();
        $this->post("/pembayaran/{$booking->access_token}", ['type' => 'remaining', 'proof' => $this->file()])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/pembayaran/'.Payment::latest('id')->value('id').'/verifikasi')->assertSessionHasNoErrors();
        $this->assertSame(0, PaymentService::summary($booking)['remaining']);

        // Serah terima oleh Staf dengan jaminan tunai. Odometer terisi dari data mobil.
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->actingAs($this->user('staff'))->get("/admin/pemesanan/{$booking->id}")->assertSee('value="20000"', false);
        $this->handover($booking, 20000, ['guarantee_type' => 'cash', 'guarantee_value' => 500000])->assertSessionHasNoErrors();

        // Kembali terlambat 3 jam 30 menit dengan biaya luar kota, BBM, dan tol.
        $this->travelTo(Carbon::parse('2027-01-14 12:30'));
        $this->giveBack($booking, 20420, ['outstation_fee' => 100000, 'fuel_fee' => 50000, 'toll_fee' => 30000, 'condition_notes' => 'Ke Semarang'])
            ->assertSessionHasNoErrors();
        $return = $booking->rentalReturn()->firstOrFail();
        $this->assertSame(210, $return->late_minutes);
        $this->assertGreaterThan(0, (int) $return->late_fee);
        $fees = (int) $return->late_fee + 180000;
        $this->assertSame($fees, (int) $return->total_additional_fee);
        $this->assertSame(20420, (int) Car::where('slug', 'toyota-avanza-g')->value('odometer'));
        $this->assertSame($fees, PaymentService::summary($booking)['remaining']);

        // Belum bisa selesai: jaminan masih ditahan dan tagihan belum lunas.
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasErrors('rental');
        $this->post("/admin/pemesanan/{$booking->id}/jaminan-kembali")->assertSessionHasNoErrors();
        $this->assertSame(0, PaymentService::summary($booking)['remaining']);
        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Completed, $booking->refresh()->booking_status);

        // Dokumen keuangan dan riwayat.
        foreach (["/admin/pemesanan/{$booking->id}/invoice", "/admin/pemesanan/{$booking->id}/kuitansi"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get("/pembayaran/{$booking->access_token}/invoice")->assertOk();
        $this->get('/admin/pelanggan/'.$booking->customer_id)->assertOk()->assertSee($booking->booking_code);
        $this->post('/cek-pemesanan', ['code' => $booking->booking_code, 'phone' => '081234567890'])->assertSee('Selesai');

        // Log aktivitas mencatat langkah-langkah pentingnya.
        foreach (['booking.approved', 'payment.created', 'handover.created', 'return.created', 'booking.completed'] as $action) {
            $this->assertDatabaseHas('activity_logs', ['action' => $action]);
        }

        // TC-13: laporan Pemilik sama dengan uang yang benar-benar masuk (nilai kontrak + biaya tambahan).
        $report = $this->actingAs($this->user('owner'))->get('/laporan?dari=2027-01-01&sampai=2027-01-31')->assertOk();
        $this->assertSame(630000 + $fees, $report['totals']['income']);
        $this->assertSame(630000 + $fees, $report['totals']['contract']);
        $this->get('/laporan/pdf?dari=2027-01-01&sampai=2027-01-31')->assertOk();
        $this->get('/laporan/excel?dari=2027-01-01&sampai=2027-01-31')->assertOk();

        $this->assertInvariants();
    }

    public function test_dengan_sopir_dan_batas_data_sopir(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/pengguna', [
            'name' => 'Joko', 'email' => 'joko@aryarental.test', 'phone' => '081200001111', 'password' => 'rahasia123', 'role' => 'driver',
            'is_active' => 1, 'license_number' => 'SIM-1', 'license_expires_at' => '2030-01-01', 'driver_status' => 'active',
        ])->assertSessionHasNoErrors();
        $joko = User::where('email', 'joko@aryarental.test')->firstOrFail();

        auth()->logout();
        $this->submit('honda-hr-v', 'with_driver', '081234567891', '2027-01-12 09:00', '2027-01-13 21:00')->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => (int) $booking->total_price, 'method' => 'cash'])->assertSessionHasNoErrors();

        // Sopir belum ditugaskan: tidak bisa serah terima.
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->handover($booking, 0)->assertSessionHasErrors('rental');
        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/sopir", ['driver_id' => $joko->id])->assertSessionHasNoErrors();
        $task = $booking->driverAssignments()->firstOrFail();

        // TC-10 dan TC-14: sopir tidak bisa membuka halaman Admin, dan tidak melihat nominal.
        $this->actingAs($joko)->get('/admin/pemesanan')->assertForbidden();
        $this->get('/admin/pembayaran')->assertForbidden();
        $this->get('/laporan')->assertForbidden();
        $this->get('/driver/dashboard')->assertOk()->assertSee($booking->booking_code)->assertDontSee('Rp');
        $this->post("/driver/tugas/{$task->id}/terima")->assertSessionHasNoErrors();

        $this->handover($booking, 0)->assertSessionHasNoErrors();
        $this->actingAs($joko)->post("/driver/tugas/{$task->id}/mulai")->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2027-01-13 20:30'));
        $this->actingAs($joko)->post("/driver/tugas/{$task->id}/selesai")->assertSessionHasNoErrors();
        $this->giveBack($booking, 300)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Completed, $booking->refresh()->booking_status);

        // Pelanggan lain dengan kode benar tetapi nomor salah tidak mendapat data apa pun.
        auth()->logout();
        $this->post('/cek-pemesanan', ['code' => $booking->booking_code, 'phone' => '081299999999'])->assertSee('Data tidak ditemukan')->assertDontSee('Budi');

        $this->assertInvariants();
    }

    public function test_dua_pemesanan_bentrok_hanya_satu_yang_disetujui(): void
    {
        // TC-06: pengajuan boleh dua (pending tidak menahan jadwal), persetujuan hanya satu.
        $this->submit('toyota-avanza-g', 'self_drive', '081111111111', '2027-01-12 09:00', '2027-01-14 09:00')->assertSessionHasNoErrors();
        auth()->logout();
        $this->submit('toyota-avanza-g', 'self_drive', '082222222222', '2027-01-13 09:00', '2027-01-15 09:00')->assertSessionHasNoErrors();
        [$first, $second] = Booking::orderBy('id')->get()->all();

        $admin = $this->user('admin');
        $this->actingAs($admin)->post("/admin/pemesanan/{$first->id}/setujui")->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$second->id}/setujui")->assertSessionHasErrors();
        $this->assertSame(BookingStatus::Pending, $second->refresh()->booking_status);

        // Setelah yang pertama dibatalkan, yang kedua bisa disetujui. Dan penolakan wajib alasan (TC-07).
        $this->post("/admin/pemesanan/{$first->id}/batalkan", ['reason' => 'Pelanggan batal'])->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$second->id}/tolak", [])->assertSessionHasErrors('reason');
        $this->post("/admin/pemesanan/{$second->id}/setujui")->assertSessionHasNoErrors();

        $this->assertInvariants();
    }

    public function test_dp_pelanggan_tidak_datang_tetap_masuk_laporan(): void
    {
        $this->submit('toyota-avanza-g', 'self_drive', '081234567890', '2027-01-12 09:00', '2027-01-14 09:00')->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $admin = $this->user('admin');
        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 210000, 'method' => 'cash'])->assertSessionHasNoErrors();

        $this->travelTo(Carbon::parse('2027-01-12 12:00'));
        $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/tidak-datang")->assertSessionHasNoErrors();

        $report = $this->actingAs($this->user('owner'))->get('/laporan?dari=2027-01-01&sampai=2027-01-31');
        $this->assertSame(210000, $report['totals']['income']);
        $this->assertSame(0, Payment::where('payment_type', PaymentType::Refund)->count());
        $this->assertInvariants();
    }
}
