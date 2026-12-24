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

class TripCostTest extends TestCase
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

    private function giveBack(Booking $booking, array $change = [])
    {
        return $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/kembali", $change + [
            'return_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10300, 'fuel_level' => 5, 'condition' => 'good',
            'photo' => UploadedFile::fake()->create('mobil.jpg', 100, 'image/jpeg'),
        ]);
    }

    private function rented(): Booking
    {
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/serah-terima", [
            'handover_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 10000, 'fuel_level' => 8,
            'documents_checked' => 1, 'photo' => UploadedFile::fake()->create('mobil.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2027-01-14 09:00'));

        return $booking;
    }

    public function test_biaya_luar_kota_bbm_tol_masuk_tagihan_dan_rinciannya_tampil(): void
    {
        $booking = $this->rented();

        $this->giveBack($booking, ['outstation_fee' => 150000, 'fuel_fee' => 120000, 'toll_fee' => 80000, 'additional_fee' => 10000])
            ->assertSessionHasErrors('condition_notes');

        $this->giveBack($booking, ['outstation_fee' => 150000, 'fuel_fee' => 120000, 'toll_fee' => 80000, 'additional_fee' => 10000, 'condition_notes' => 'Ke Semarang, tol Kudus-Semarang'])
            ->assertSessionHasNoErrors();

        $return = $booking->rentalReturn()->first();
        $this->assertSame([150000, 120000, 80000, 360000], [(int) $return->outstation_fee, (int) $return->fuel_fee, (int) $return->toll_fee, (int) $return->total_additional_fee]);
        $this->assertSame(360000, \App\Services\PaymentService::summary($booking)['remaining']);

        $admin = $this->user('admin');
        $this->actingAs($admin)->get("/admin/pemesanan/{$booking->id}")->assertSee('Biaya luar kota')->assertSee('Biaya BBM')->assertSee('Biaya tol dan parkir');
        $this->actingAs($admin)->get("/admin/pemesanan/{$booking->id}/kuitansi")->assertSee('Biaya luar kota')->assertSee('Rp120.000');
        $this->get("/pembayaran/{$booking->access_token}")->assertOk()->assertSee('Rp360.000');
        $this->actingAs($admin)->get("/admin/pemesanan/{$booking->id}/invoice")->assertOk();

        // Belum bisa selesai sebelum biaya tambahan dibayar.
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasErrors('rental');
        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 360000, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/selesai")->assertSessionHasNoErrors();
    }

    public function test_biaya_tidak_boleh_negatif_atau_bukan_angka(): void
    {
        $booking = $this->rented();

        foreach (['outstation_fee', 'fuel_fee', 'toll_fee'] as $field) {
            $this->giveBack($booking, [$field => -1, 'condition_notes' => 'x'])->assertSessionHasErrors($field);
            $this->giveBack($booking, [$field => 'abc', 'condition_notes' => 'x'])->assertSessionHasErrors($field);
        }

        $this->assertNull($booking->rentalReturn()->first());
    }

    public function test_tanpa_biaya_tambahan_tagihan_tetap(): void
    {
        $booking = $this->rented();
        $this->giveBack($booking)->assertSessionHasNoErrors();

        $return = $booking->rentalReturn()->first();
        $this->assertSame([0, 0, 0, 0], [(int) $return->outstation_fee, (int) $return->fuel_fee, (int) $return->toll_fee, (int) $return->total_additional_fee]);
    }

    public function test_ringkasan_laporan_menghitung_biaya_baru(): void
    {
        $booking = $this->rented();
        $this->giveBack($booking, ['toll_fee' => 50000, 'condition_notes' => 'Tol'])->assertSessionHasNoErrors();

        $this->assertSame(750000, (int) $booking->refresh()->total_price + (int) $booking->rentalReturn->total_additional_fee);
    }
}
