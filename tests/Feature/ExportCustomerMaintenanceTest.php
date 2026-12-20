<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarMaintenance;
use App\Models\Expense;
use App\Models\User;
use App\Support\Pdf;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** Tahap 11a: invoice PDF, ekspor laporan, riwayat pelanggan, riwayat perawatan mobil. */
class ExportCustomerMaintenanceTest extends TestCase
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

    private function buat(array $change = []): Booking
    {
        $this->actingAs($this->user('admin'))->post('/admin/pemesanan/baru', $change + [
            'car_id' => $this->carId(), 'source' => 'walk_in', 'name' => 'Sari', 'phone' => '081299990000', 'address' => 'Jepara',
            'rental_type' => 'self_drive', 'start_at' => '2027-01-10T08:00', 'end_at' => '2027-01-11T08:00',
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi', 'approve_now' => 1,
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    private function pdfOnly(): void
    {
        if (! Pdf::available()) {
            $this->markTestSkipped('Paket dompdf belum terpasang (composer require dompdf/dompdf).');
        }
    }

    public function test_invoice_pdf_untuk_admin_dan_pelanggan(): void
    {
        $this->pdfOnly();
        $booking = $this->buat();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 100000, 'method' => 'cash'])->assertSessionHasNoErrors();

        $admin = $this->get("/admin/pemesanan/{$booking->id}/invoice");
        $admin->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $admin->getContent());
        $this->assertStringContainsString("invoice-{$booking->booking_code}.pdf", $admin->headers->get('Content-Disposition'));

        // Halaman pelanggan memakai token, tanpa login.
        $this->post('/logout');
        $public = $this->get("/pembayaran/{$booking->access_token}/invoice");
        $public->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $public->getContent());
        $this->get('/pembayaran/salah/invoice')->assertNotFound();
        $this->get("/admin/pemesanan/{$booking->id}/invoice")->assertRedirect('/login');
        $this->actingAs($this->user('driver'))->get("/admin/pemesanan/{$booking->id}/invoice")->assertForbidden();
    }

    public function test_invoice_tidak_ada_untuk_pemesanan_menunggu(): void
    {
        $this->pdfOnly();
        $booking = $this->buat(['approve_now' => 0, 'phone' => '081200001111']);
        $this->get("/admin/pemesanan/{$booking->id}/invoice")->assertNotFound();
        $this->get("/pembayaran/{$booking->access_token}/invoice")->assertNotFound();
    }

    public function test_laporan_pdf_dan_excel_hanya_untuk_pemilik_dan_admin(): void
    {
        $booking = $this->buat();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 350000, 'method' => 'cash'])->assertSessionHasNoErrors();
        $query = '?dari=2027-01-01&sampai=2027-01-31';

        foreach (['owner', 'admin'] as $role) {
            $this->actingAs($this->user($role))->get('/laporan'.$query)->assertOk()->assertSee('Unduh PDF')->assertSee('Unduh Excel');
        }

        foreach (['staff', 'driver'] as $role) {
            $this->actingAs($this->user($role))->get('/laporan/excel'.$query)->assertForbidden();
            $this->actingAs($this->user($role))->get('/laporan/pdf'.$query)->assertForbidden();
        }

        $this->post('/logout');
        $this->get('/laporan/excel')->assertRedirect('/login');
    }

    public function test_laporan_excel_berisi_data_periode(): void
    {
        $booking = $this->buat();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 350000, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->post('/admin/pengeluaran', ['expense_date' => '2027-01-10', 'category' => 'fuel', 'description' => 'BBM <test> & "uji"', 'amount' => 50000])->assertSessionHasNoErrors();

        $response = $this->actingAs($this->user('owner'))->get('/laporan/excel?dari=2027-01-01&sampai=2027-01-31');
        $response->assertOk();
        $this->assertStringContainsString('laporan-20270101-20270131.xlsx', $response->headers->get('Content-Disposition'));

        $file = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file));
        $workbook = $zip->getFromName('xl/workbook.xml');
        foreach (['Ringkasan', 'Pembayaran', 'Pengeluaran', 'Per kategori', 'Mobil', 'Sopir'] as $sheet) {
            $this->assertStringContainsString('name="'.$sheet.'"', $workbook);
        }
        $summary = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('<v>350000</v>', $summary);
        $this->assertStringContainsString('<v>300000</v>', $summary); // 350.000 - 50.000
        $this->assertStringContainsString($booking->booking_code, $zip->getFromName('xl/worksheets/sheet2.xml'));
        // Karakter khusus di-escape, berkas XML tetap valid.
        $expenses = $zip->getFromName('xl/worksheets/sheet3.xml');
        $this->assertStringContainsString('BBM &lt;test&gt; &amp; &quot;uji&quot;', $expenses);
        foreach (range(1, 6) as $i) {
            $this->assertNotFalse(simplexml_load_string($zip->getFromName("xl/worksheets/sheet{$i}.xml")));
        }
        $zip->close();
    }

    public function test_laporan_pdf_terunduh(): void
    {
        $this->pdfOnly();
        $this->buat();
        $response = $this->actingAs($this->user('owner'))->get('/laporan/pdf?dari=2027-01-01&sampai=2027-01-31');
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_riwayat_pelanggan_digabung_menurut_nomor_whatsapp(): void
    {
        $this->buat();
        // Nomor sama, ejaan nama dan alamat berbeda: tetap satu pelanggan.
        $second = $this->buat(['name' => 'Sari W.', 'address' => 'Jepara kota', 'start_at' => '2027-01-20T08:00', 'end_at' => '2027-01-21T08:00']);
        $this->buat(['name' => 'Rudi', 'phone' => '081211223344', 'car_id' => $this->carId('honda-hr-v')]);

        $list = $this->get('/admin/pelanggan');
        $list->assertOk()->assertSee('081299990000')->assertSee('081211223344');
        $this->assertSame(2, substr_count($list->getContent(), 'Riwayat</a>'));

        $show = $this->get('/admin/pelanggan/'.$second->customer_id);
        $show->assertOk()->assertSee('Sari W.')->assertSee('Nama lain')->assertSee('Total pemesanan');
        $this->assertSame(2, substr_count($show->getContent(), 'AR-'));
        $show->assertDontSee('081211223344');

        $this->get('/admin/pelanggan?q=Rudi')->assertSee('Rudi')->assertDontSee('081299990000');
        $this->get('/admin/pemesanan/'.$second->id)->assertSee('(riwayat)');
    }

    public function test_akses_pelanggan_hanya_admin_dan_staf(): void
    {
        $booking = $this->buat();

        $this->actingAs($this->user('staff'))->get('/admin/pelanggan')->assertOk();
        $this->actingAs($this->user('staff'))->get('/admin/pelanggan/'.$booking->customer_id)->assertOk();
        foreach (['owner', 'driver'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/pelanggan')->assertForbidden();
            $this->actingAs($this->user($role))->get('/admin/pelanggan/'.$booking->customer_id)->assertForbidden();
        }
        $this->post('/logout');
        $this->get('/admin/pelanggan')->assertRedirect('/login');
    }

    private function perawatan(array $change = [])
    {
        return $this->actingAs($this->user('admin'))->post('/admin/mobil/'.$this->carId().'/perawatan', $change + [
            'maintenance_type' => 'Servis rutin', 'description' => 'Ganti oli', 'status' => 'scheduled',
            'start_at' => '2027-01-20T08:00', 'end_at' => '2027-01-21T17:00',
        ]);
    }

    public function test_perawatan_dicatat_dan_memblokir_jadwal_mobil(): void
    {
        $this->perawatan()->assertSessionHasNoErrors();
        $item = CarMaintenance::firstOrFail();
        $this->assertSame('scheduled', $item->status);

        $car = Car::find($this->carId());
        $this->assertFalse($car->isAvailableBetween(Carbon::parse('2027-01-20 10:00'), Carbon::parse('2027-01-22 10:00')));
        $this->assertTrue($car->isAvailableBetween(Carbon::parse('2027-01-22 10:00'), Carbon::parse('2027-01-23 10:00')));

        $this->get('/admin/mobil/'.$car->id.'/edit')->assertOk()->assertSee('Riwayat Perawatan')->assertSee('Servis rutin');

        // Pemesanan baru di jadwal perawatan ditolak.
        $this->actingAs($this->user('admin'))->post('/admin/pemesanan/baru', [
            'car_id' => $car->id, 'source' => 'walk_in', 'name' => 'Sari', 'phone' => '081299990000', 'address' => 'Jepara',
            'rental_type' => 'with_driver', 'start_at' => '2027-01-20T10:00', 'end_at' => '2027-01-21T10:00',
            'pickup_location' => 'G', 'return_location' => 'G',
        ])->assertSessionHasErrors('start_at');
    }

    public function test_perawatan_ditolak_jika_bentrok_dengan_pemesanan_disetujui(): void
    {
        $booking = $this->buat(['start_at' => '2027-01-20T09:00', 'end_at' => '2027-01-21T09:00']);

        $this->perawatan()->assertSessionHasErrors('maintenance');
        $this->assertSame(0, CarMaintenance::count());
        $this->get('/admin/mobil/'.$this->carId().'/edit')->assertOk();

        // Setelah pemesanan dibatalkan, perawatan boleh.
        $this->post("/admin/pemesanan/{$booking->id}/batalkan", ['reason' => 'Pindah jadwal'])->assertSessionHasNoErrors();
        $this->perawatan()->assertSessionHasNoErrors();
        $this->assertSame(1, CarMaintenance::count());
    }

    public function test_validasi_perawatan(): void
    {
        $this->perawatan(['end_at' => '2027-01-19T08:00'])->assertSessionHasErrors('maintenance');
        $this->perawatan(['status' => 'in_progress'])->assertSessionHasErrors('maintenance'); // mulai di masa depan
        $this->perawatan(['status' => 'completed'])->assertSessionHasErrors('status');
        $this->perawatan(['maintenance_type' => ''])->assertSessionHasErrors('maintenance_type');
        $this->assertSame(0, CarMaintenance::count());

        // Tanpa perkiraan selesai: berlaku terbuka.
        $this->perawatan(['status' => 'in_progress', 'start_at' => '2027-01-10T07:00', 'end_at' => ''])->assertSessionHasNoErrors();
        $this->assertNull(CarMaintenance::firstOrFail()->end_at);
    }

    public function test_perawatan_selesai_mencatat_pengeluaran_sekali(): void
    {
        $this->perawatan()->assertSessionHasNoErrors();
        $item = CarMaintenance::firstOrFail();
        $url = '/admin/mobil/'.$this->carId()."/perawatan/{$item->id}/selesai";

        $this->post($url, ['end_at' => '2027-01-11T08:00', 'cost' => 450000, 'category' => 'service'])->assertSessionHasErrors('maintenance'); // sebelum mulai

        $this->travelTo(Carbon::parse('2027-01-21 12:00'));
        $this->post($url, ['end_at' => '2027-01-22T08:00', 'cost' => 450000, 'category' => 'service'])->assertSessionHasErrors('maintenance'); // masa depan
        $this->post($url, ['end_at' => '2027-01-21T11:00', 'cost' => 'abc', 'category' => 'service'])->assertSessionHasErrors('cost');
        $this->post($url, ['end_at' => '2027-01-21T11:00', 'cost' => 450000, 'category' => 'service'])->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertSame('completed', $item->status);
        $this->assertSame(450000, (int) $item->cost);
        $expense = Expense::firstOrFail();
        $this->assertSame($item->id, $expense->maintenance_id);
        $this->assertSame(450000, (int) $expense->amount);
        $this->assertSame($this->carId(), $expense->car_id);

        // Tidak bisa diselesaikan atau dibatalkan lagi, pengeluaran tidak ganda.
        $this->post($url, ['end_at' => '2027-01-21T11:00', 'cost' => 450000, 'category' => 'service'])->assertSessionHasErrors('maintenance');
        $this->post('/admin/mobil/'.$this->carId()."/perawatan/{$item->id}/batal")->assertSessionHasErrors('maintenance');
        $this->assertSame(1, Expense::count());

        // Perawatan selesai tidak lagi memblokir mobil.
        $this->assertTrue(Car::find($this->carId())->isAvailableBetween(Carbon::parse('2027-01-21 12:00'), Carbon::parse('2027-01-22 12:00')));
    }

    public function test_perawatan_dibatalkan_membuka_jadwal_dan_hanya_admin(): void
    {
        $this->perawatan()->assertSessionHasNoErrors();
        $item = CarMaintenance::firstOrFail();

        foreach (['staff', 'owner', 'driver'] as $role) {
            $this->actingAs($this->user($role))->post('/admin/mobil/'.$this->carId().'/perawatan', ['maintenance_type' => 'X', 'status' => 'scheduled', 'start_at' => '2027-02-01T08:00'])->assertForbidden();
            $this->actingAs($this->user($role))->post('/admin/mobil/'.$this->carId()."/perawatan/{$item->id}/batal")->assertForbidden();
        }

        $this->actingAs($this->user('admin'))->post('/admin/mobil/'.$this->carId()."/perawatan/{$item->id}/batal")->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $item->refresh()->status);
        $this->assertTrue(Car::find($this->carId())->isAvailableBetween(Carbon::parse('2027-01-20 10:00'), Carbon::parse('2027-01-22 10:00')));

        // Perawatan milik mobil lain tidak bisa diakses lewat URL mobil ini.
        $other = $this->carId('honda-hr-v');
        $this->post("/admin/mobil/{$other}/perawatan/{$item->id}/batal")->assertNotFound();
    }
}
