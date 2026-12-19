<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Expense;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2027-01-10 06:00'));
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@aryarental.test")->firstOrFail();
    }

    private function avanza(): Car
    {
        return Car::where('slug', 'toyota-avanza-g')->firstOrFail();
    }

    private function expense(array $change = [])
    {
        return $this->post('/admin/pengeluaran', $change + [
            'expense_date' => '2027-01-09', 'category' => 'fuel', 'description' => 'Isi BBM',
            'amount' => 100000, 'car_id' => $this->avanza()->id,
        ]);
    }

    /** Sewa Avanza 2 hari = 700.000, lunas tunai, mobil diserahkan. */
    private function rental(): Booking
    {
        $this->post('/armada/toyota-avanza-g/pesan', [
            'name' => 'Budi', 'phone' => '081234567890', 'address' => 'Kudus', 'rental_type' => 'self_drive',
            'start_at' => '2027-01-10T09:00', 'end_at' => '2027-01-12T09:00',
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ])->assertSessionHasNoErrors();
        $booking = Booking::latest('id')->firstOrFail();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 700000, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2027-01-10 09:00'));
        $this->post("/admin/pemesanan/{$booking->id}/serah-terima", [
            'handover_date' => now()->format('Y-m-d\TH:i'), 'odometer' => 1000, 'fuel_level' => 8,
            'documents_checked' => 1, 'photo' => UploadedFile::fake()->create('m.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        return $booking->refresh();
    }

    public function test_angka_laporan_sesuai_transaksi_pada_periode(): void
    {
        $this->rental();
        $this->expense()->assertSessionHasNoErrors();
        $this->expense(['car_id' => '', 'category' => 'operational', 'amount' => 50000, 'description' => 'Listrik'])->assertSessionHasNoErrors();
        $this->expense(['expense_date' => '2026-12-31', 'amount' => 999000, 'description' => 'Biaya Desember'])->assertSessionHasNoErrors();
        // Dihapus: tidak ikut dihitung, tetapi barisnya tetap ada.
        $this->expense(['amount' => 777000, 'description' => 'Salah ketik'])->assertSessionHasNoErrors();
        $wrong = Expense::latest('id')->firstOrFail();
        $this->delete("/admin/pengeluaran/{$wrong->id}")->assertSessionHasNoErrors();
        $this->assertSoftDeleted($wrong);
        $this->assertSame($this->user('admin')->id, $wrong->fresh()->deleted_by);

        $page = $this->actingAs($this->user('owner'))->get('/laporan')->assertOk();
        $this->assertSame(700000, $page['totals']['income']);
        $this->assertSame(150000, $page['totals']['expense']);
        $this->assertSame(550000, $page['totals']['profit']);
        $this->assertSame(700000, $page['totals']['contract']);
        $car = $page['cars']->firstWhere('plate', $this->avanza()->license_plate);
        $this->assertSame([1, 2, 700000, 100000], [$car['rentals'], $car['days'], $car['income'], $car['expense']]);
        $this->assertSame(999000, $page['monthly'][4]['expense']);
        $page->assertSee('Rp550.000')->assertDontSee('Salah ketik')->assertDontSee('Biaya Desember');

        $old = $this->get('/laporan?dari=2026-12-01&sampai=2026-12-31')->assertOk();
        $this->assertSame([0, 999000, -999000], [$old['totals']['income'], $old['totals']['expense'], $old['totals']['profit']]);
        // Tanggal ngawur dan terbalik tidak membuat galat.
        $this->get('/laporan?dari=2027-02-31&sampai=abc')->assertOk();
        $this->assertSame(700000, $this->get('/laporan?dari=2027-01-31&sampai=2027-01-01')['totals']['income']);
    }

    public function test_refund_mengurangi_pendapatan(): void
    {
        $this->travelTo(Carbon::parse('2027-01-09 08:00'));
        $this->post('/armada/toyota-avanza-g/pesan', [
            'name' => 'Sari', 'phone' => '081111111111', 'address' => 'Kudus', 'rental_type' => 'with_driver',
            'start_at' => '2027-01-15T09:00', 'end_at' => '2027-01-16T09:00', 'pickup_location' => 'A', 'return_location' => 'A',
        ])->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/setujui");
        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 500000, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/batalkan", ['reason' => 'Batal'])->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/refund", ['amount' => 300000, 'method' => 'cash'])->assertSessionHasNoErrors();

        $page = $this->get('/laporan')->assertOk();
        $this->assertSame([200000, 300000], [$page['totals']['income'], $page['totals']['refunds']]);
    }

    public function test_dashboard_pemilik_dan_hak_akses(): void
    {
        $this->rental();
        $page = $this->actingAs($this->user('owner'))->get('/owner/dashboard')->assertOk()->assertSee('Rp700.000');
        $this->assertSame(1, $page['now']['rented']);
        $this->assertSame(0, $page['now']['unpaid']);

        // Pemilik hanya membaca.
        foreach (['/admin/pengeluaran', '/admin/pemesanan', '/admin/pengguna', '/admin/dashboard'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->expense()->assertForbidden();

        $this->actingAs($this->user('driver'))->get('/laporan')->assertForbidden();
        $this->actingAs($this->user('staff'))->get('/laporan')->assertForbidden();
        $this->get('/owner/dashboard')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/laporan')->assertOk();
    }

    public function test_staf_berizin_hanya_melihat_catatannya_dan_tidak_bisa_menghapus(): void
    {
        $staff = $this->user('staff');
        $this->actingAs($this->user('admin'));
        $this->expense(['description' => 'Punya admin'])->assertSessionHasNoErrors();
        $admins = Expense::firstOrFail();

        $this->actingAs($staff)->get('/admin/pengeluaran')->assertForbidden();
        $this->expense()->assertForbidden();

        $this->actingAs($this->user('admin'))->put("/admin/pengguna/{$staff->id}", [
            'name' => $staff->name, 'email' => $staff->email, 'role' => 'staff', 'is_active' => 1, 'can_expense' => 1,
        ])->assertSessionHasNoErrors();

        $this->actingAs($staff->fresh());
        $this->expense(['description' => 'Cuci mobil', 'proof' => UploadedFile::fake()->create('nota.jpg', 50, 'image/jpeg')])->assertSessionHasNoErrors();
        $mine = Expense::latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($mine->proof_file);
        $this->get('/admin/pengeluaran')->assertOk()->assertSee('Cuci mobil')->assertDontSee('Punya admin');
        $this->get("/admin/pengeluaran/{$mine->id}/nota")->assertOk();
        $this->get("/admin/pengeluaran/{$admins->id}/nota")->assertNotFound();
        $this->delete("/admin/pengeluaran/{$mine->id}")->assertForbidden();
    }

    public function test_validasi_pengeluaran(): void
    {
        $this->actingAs($this->user('admin'));
        $this->expense(['expense_date' => '2027-01-11'])->assertSessionHasErrors('expense_date');
        $this->expense(['amount' => 0])->assertSessionHasErrors('amount');
        $this->expense(['category' => 'xx'])->assertSessionHasErrors('category');
        $this->expense(['description' => ''])->assertSessionHasErrors('description');
        $this->expense(['proof' => UploadedFile::fake()->create('a.exe', 10)])->assertSessionHasErrors('proof');
        $this->assertSame(0, Expense::count());
    }
}
