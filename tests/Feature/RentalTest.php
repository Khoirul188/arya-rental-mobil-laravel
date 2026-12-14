<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Services\RentalService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RentalTest extends TestCase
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

    /** Avanza, 2 hari x 350.000 = 700.000, 12 Jan 09:00 sampai 14 Jan 09:00. */
    private function booking(string $phone = '081234567890', string $start = '2027-01-12 09:00', string $end = '2027-01-14 09:00', bool $paid = true): Booking
    {
        $this->post('/armada/toyota-avanza-g/pesan', [
            'name' => 'Budi', 'phone' => $phone, 'address' => 'Kudus', 'rental_type' => 'self_drive',
            'start_at' => str_replace(' ', 'T', $start), 'end_at' => str_replace(' ', 'T', $end),
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $booking = Booking::latest('id')->firstOrFail();
        $this->actingAs($this->admin())->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();

        if ($paid) {
            $this->pay($booking, (int) $booking->total_price);
        }

        return $booking->refresh();
    }

    private function pay(Booking $booking, int $amount): void
    {
        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => $amount, 'method' => 'cash'])->assertSessionHasNoErrors();
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->create('mobil.jpg', 100, 'image/jpeg');
    }

    private function handover(Booking $booking, array $change = [])
    {
        return $this->post("/admin/pemesanan/{$booking->id}/serah-terima", $change + [
            'handover_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10000, 'fuel_level' => 8,
            'documents_checked' => 1, 'photo' => $this->photo(),
        ]);
    }

    private function giveBack(Booking $booking, array $change = [])
    {
        return $this->post("/admin/pemesanan/{$booking->id}/kembali", $change + [
            'return_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10250, 'fuel_level' => 8,
            'condition' => 'good', 'photo' => $this->photo(),
        ]);
    }

    public function test_alur_tepat_waktu_sampai_selesai(): void
    {
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->handover($booking)->assertSessionHasNoErrors();
        $this->handover($booking)->assertSessionHasErrors('rental');
        $this->get('/admin/serah-terima')->assertOk()->assertSee($booking->booking_code);
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasErrors('rental');
        $this->post("/admin/pemesanan/{$booking->id}/batalkan", ['reason' => 'x'])->assertSessionHasErrors('booking');

        $this->travelTo(Carbon::parse('2027-01-14 09:45')); // masih dalam toleransi 60 menit
        $this->giveBack($booking)->assertSessionHasNoErrors();
        $this->assertSame(0, (int) $booking->rentalReturn()->first()->total_additional_fee);
        $this->assertSame(2, $booking->inspections()->count());

        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Completed, $booking->refresh()->booking_status);
        $this->get("/admin/pemesanan/{$booking->id}")->assertOk()->assertSee('250 km ditempuh');
        $this->get("/admin/pemesanan/{$booking->id}/foto/serah")->assertOk();
    }

    public function test_denda_dan_biaya_menambah_tagihan(): void
    {
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->handover($booking);
        $this->travelTo(Carbon::parse('2027-01-14 11:30')); // 2,5 jam -> 3 jam x 35.000

        $this->giveBack($booking, ['damage_fee' => 200000])->assertSessionHasErrors('condition_notes');
        $this->giveBack($booking, ['odometer' => 9999])->assertSessionHasErrors('rental');
        $this->giveBack($booking, ['damage_fee' => 200000, 'condition_notes' => 'Bumper lecet'])->assertSessionHasNoErrors();

        $return = $booking->rentalReturn()->first();
        $this->assertSame([150, 105000, 305000], [$return->late_minutes, (int) $return->late_fee, (int) $return->total_additional_fee]);
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasErrors('rental');

        $this->get("/pembayaran/{$booking->access_token}")->assertOk()->assertSee('Rp305.000');
        $this->pay($booking, 305000);
        $this->get("/admin/pemesanan/{$booking->id}/kuitansi")->assertSee('Denda terlambat')->assertSee('Rp105.000');
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasNoErrors();
    }

    public function test_perhitungan_denda(): void
    {
        $booking = $this->booking(paid: false);
        $fee = fn (string $time) => RentalService::lateness($booking, Carbon::parse($time))['fee'];

        $this->assertSame(0, $fee('2027-01-14 08:00'));
        $this->assertSame(0, $fee('2027-01-14 10:00'));
        $this->assertSame(70000, $fee('2027-01-14 10:01'));
        $this->assertSame(350000, $fee('2027-01-14 23:00'));  // 14 jam, dibatasi satu hari
        $this->assertSame(420000, $fee('2027-01-15 11:00'));  // 1 hari + 2 jam
    }

    public function test_syarat_serah_terima(): void
    {
        $booking = $this->booking(paid: false);
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));

        $this->handover($booking)->assertSessionHasErrors('rental'); // belum dibayar
        $this->pay($booking, 210000);
        $this->handover($booking)->assertSessionHasErrors('rental'); // harus lunas
        Setting::updateOrCreate(['key' => 'handover_requirement'], ['value' => 'dp']);
        $this->handover($booking, ['documents_checked' => null])->assertSessionHasErrors('documents_checked');
        $this->handover($booking, ['photo' => null])->assertSessionHasErrors('photo');
        $this->handover($booking, ['handover_date' => '2027-01-13T09:00'])->assertSessionHasErrors('handover_date');
        $this->assertSame([], Storage::disk('local')->allFiles('rental-photos'));
        $this->handover($booking)->assertSessionHasNoErrors();
    }

    public function test_mobil_rusak_tidak_bisa_dipesan(): void
    {
        $next = $this->booking('085678901234', '2027-01-20 09:00', '2027-01-21 09:00', false);
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->handover($booking);

        $this->travelTo(Carbon::parse('2027-01-13 09:00'));
        $this->giveBack($booking, ['condition' => 'needs_repair', 'condition_notes' => 'Kopling'])
            ->assertSessionHas('status', fn ($message) => str_contains($message, $next->booking_code));

        $this->assertSame(CarStatus::Maintenance, $booking->car->refresh()->status);
        auth()->logout();
        $this->get('/armada/toyota-avanza-g')->assertNotFound();
    }

    public function test_ketersediaan_saat_disewa_terlambat_dan_kembali_lebih_awal(): void
    {
        $booking = $this->booking();
        $car = $booking->car;
        $free = fn (string $from, string $to) => $car->isAvailableBetween(Carbon::parse($from), Carbon::parse($to));
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->handover($booking);

        $this->assertTrue($free('2027-01-20 09:00', '2027-01-21 09:00'), 'Sewa berjalan tidak menutup jadwal bulan depan');
        $this->travelTo(Carbon::parse('2027-01-14 12:00'));
        $this->assertFalse($free('2027-01-20 09:00', '2027-01-21 09:00'), 'Terlambat kembali menahan jadwal');

        $this->travelTo(Carbon::parse('2027-01-13 09:00'));
        $this->giveBack($booking);
        $this->assertTrue($free('2027-01-13 10:00', '2027-01-14 09:00'), 'Kembali lebih awal membebaskan sisa jadwal');
    }

    public function test_mobil_yang_masih_keluar_tidak_bisa_diserahkan_lagi(): void
    {
        $first = $this->booking();
        $second = $this->booking('085678901234', '2027-01-14 12:00', '2027-01-15 12:00');
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->handover($first);
        $this->travelTo(Carbon::parse('2027-01-14 12:00'));

        $this->handover($second)->assertSessionHasErrors('rental');
        $this->get('/admin/serah-terima')->assertSee('Terlambat kembali');
    }

    public function test_hanya_admin_dan_staf_yang_bisa_mencatat_serah_terima(): void
    {
        $booking = $this->booking();
        auth()->logout();
        $this->handover($booking)->assertRedirect('/login');
        foreach (['driver', 'owner'] as $role) {
            $this->actingAs(User::where('email', "{$role}@aryarental.test")->firstOrFail());
            $this->handover($booking)->assertForbidden();
        }

        // Sejak tahap 9, Staf punya akses serah terima.
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->actingAs(User::where('email', 'staff@aryarental.test')->firstOrFail());
        $this->handover($booking)->assertSessionHasNoErrors();
    }
}
