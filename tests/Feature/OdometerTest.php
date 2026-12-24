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

class OdometerTest extends TestCase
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

    private function car(): \App\Models\Car
    {
        return \App\Models\Car::where('slug', 'toyota-avanza-g')->firstOrFail();
    }

    private function handover(Booking $booking, int $odometer)
    {
        return $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/serah-terima", [
            'handover_date' => now()->format('Y-m-d\TH:i'), 'odometer' => $odometer, 'fuel_level' => 8,
            'documents_checked' => 1, 'photo' => UploadedFile::fake()->create('mobil.jpg', 100, 'image/jpeg'),
        ]);
    }

    private function giveBack(Booking $booking, int $odometer)
    {
        return $this->actingAs($this->user('staff'))->post("/admin/pemesanan/{$booking->id}/kembali", [
            'return_date' => now()->format('Y-m-d\TH:i'), 'odometer' => $odometer, 'fuel_level' => 6, 'condition' => 'good',
            'photo' => UploadedFile::fake()->create('mobil.jpg', 100, 'image/jpeg'),
        ]);
    }

    private function carForm(array $change = []): array
    {
        $car = $this->car();

        return $change + [
            'category_id' => $car->category_id, 'name' => $car->name, 'brand' => $car->brand, 'model' => $car->model,
            'license_plate' => $car->license_plate, 'year' => $car->year, 'odometer' => $car->odometer,
            'transmission' => $car->transmission, 'fuel_type' => $car->fuel_type, 'passenger_capacity' => $car->passenger_capacity,
            'price_per_day' => $car->price_per_day, 'status' => $car->status->value,
        ];
    }

    public function test_odometer_wajib_saat_tambah_mobil_dan_tidak_boleh_negatif(): void
    {
        $admin = $this->user('admin');
        $base = $this->carForm(['name' => 'Mobil Baru', 'license_plate' => 'K 7777 AA']);

        $this->actingAs($admin)->post('/admin/mobil', array_diff_key($base, ['odometer' => 1]))->assertSessionHasErrors('odometer');
        $this->actingAs($admin)->post('/admin/mobil', ['odometer' => -5] + $base)->assertSessionHasErrors('odometer');
        $this->actingAs($admin)->post('/admin/mobil', ['odometer' => 25000] + $base)->assertSessionHasNoErrors();

        $this->assertSame(25000, (int) \App\Models\Car::where('license_plate', 'K 7777 AA')->value('odometer'));
    }

    public function test_form_serah_terima_dan_pengembalian_terisi_otomatis(): void
    {
        $this->car()->update(['odometer' => 48500]);
        $booking = $this->booking();
        $staff = $this->user('staff');

        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->actingAs($staff)->get("/admin/pemesanan/{$booking->id}")->assertSee('value="48500"', false);

        $this->handover($booking, 48500)->assertSessionHasNoErrors();
        $this->actingAs($staff)->get("/admin/pemesanan/{$booking->id}")->assertSee('value="48500"', false);
    }

    public function test_serah_terima_tidak_boleh_lebih_kecil_dari_odometer_mobil(): void
    {
        $this->car()->update(['odometer' => 48500]);
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));

        $this->handover($booking, 48000)->assertSessionHasErrors('rental');
        $this->assertNull($booking->handover()->first());
        $this->handover($booking, 48500)->assertSessionHasNoErrors();
    }

    public function test_pengembalian_memperbarui_odometer_mobil_otomatis(): void
    {
        $this->car()->update(['odometer' => 48500]);
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->handover($booking, 48500)->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2027-01-14 09:00'));

        $this->giveBack($booking, 48400)->assertSessionHasErrors('rental');
        $this->assertSame(48500, (int) $this->car()->odometer);

        $this->giveBack($booking, 48820)->assertSessionHasNoErrors();
        $this->assertSame(48820, (int) $this->car()->odometer);
        $this->assertSame(320, $booking->rentalReturn()->first()->odometer - $booking->handover()->first()->odometer);
    }

    public function test_admin_ubah_odometer_tercatat_di_log_dan_staf_tidak_boleh(): void
    {
        $car = $this->car();

        $this->actingAs($this->user('staff'))->put("/admin/mobil/{$car->id}", $this->carForm(['odometer' => 99999]))->assertForbidden();
        $this->assertNotSame(99999, (int) $this->car()->odometer);

        $this->actingAs($this->user('admin'))->put("/admin/mobil/{$car->id}", $this->carForm(['odometer' => 30500]))->assertSessionHasNoErrors();
        $this->assertSame(30500, (int) $this->car()->odometer);
        $this->assertDatabaseHas('activity_logs', ['action' => 'car.updated']);
        $this->assertStringContainsString('odometer', \App\Models\ActivityLog::where('action', 'car.updated')->latest('id')->value('description'));
    }

    public function test_odometer_tidak_bisa_diubah_saat_mobil_disewa(): void
    {
        $this->car()->update(['odometer' => 48500]);
        $booking = $this->booking();
        $this->travelTo(Carbon::parse('2027-01-12 09:00'));
        $this->handover($booking, 48500)->assertSessionHasNoErrors();

        $admin = $this->user('admin');
        $this->actingAs($admin)->put("/admin/mobil/{$this->car()->id}", $this->carForm(['odometer' => 10]))->assertSessionHasErrors('odometer');
        $this->assertSame(48500, (int) $this->car()->odometer);

        // Mengirim form dengan angka yang sama (ubah data lain) tetap boleh.
        $this->actingAs($admin)->put("/admin/mobil/{$this->car()->id}", $this->carForm(['price_per_day' => 360000]))->assertSessionHasNoErrors();

        $this->travelTo(Carbon::parse('2027-01-14 09:00'));
        $this->giveBack($booking, 48700)->assertSessionHasNoErrors();
        $this->actingAs($admin)->put("/admin/mobil/{$this->car()->id}", $this->carForm(['odometer' => 48650]))->assertSessionHasNoErrors();
        $this->assertSame(48650, (int) $this->car()->odometer);
    }
}
