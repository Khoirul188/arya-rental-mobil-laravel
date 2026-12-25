<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pengujian keamanan PRD 17.2: unggahan, XSS, mass assignment, IDOR, akun nonaktif, pembatasan percobaan. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const XSS = '<script>alert("x")</script>';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(Carbon::parse('2027-01-10 08:00'));
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@aryarental.test")->firstOrFail();
    }

    private function image(string $name = 'a.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 20, 'image/jpeg');
    }

    /**
     * Berkas asli yang isinya BUKAN gambar (teks berawalan tag PHP) dengan nama gambar.
     * UploadedFile::fake() menebak jenis dari nama, jadi tidak cocok untuk uji ini.
     * Isinya sengaja tidak memuat pola webshell: antivirus Windows (Defender) bisa mengunci/menghapus
     * berkas seperti itu dan membuat tes gagal karena sebab yang bukan bug aplikasi.
     */
    private function evil(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'evil');
        file_put_contents($path, "<?php\n// ini bukan gambar\n");

        return new UploadedFile($path, $name, 'image/jpeg', null, true);
    }

    private function payload(array $change = []): array
    {
        return $change + [
            'name' => 'Budi', 'phone' => '081234567890', 'address' => 'Kudus', 'rental_type' => 'self_drive',
            'start_at' => '2027-01-12T09:00', 'end_at' => '2027-01-14T09:00', 'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
            'ktp' => $this->image('ktp.jpg'), 'sim' => $this->image('sim.jpg'),
        ];
    }

    private function book(array $change = [], string $slug = 'toyota-avanza-g'): Booking
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->post("/armada/{$slug}/pesan", $this->payload($change))->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    public function test_berkas_dengan_isi_berbahaya_ditolak_walau_namanya_jpg(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $evil = fn (string $name) => $this->evil($name);

        $this->post('/armada/toyota-avanza-g/pesan', $this->payload(['ktp' => $evil('ktp.jpg')]))->assertSessionHasErrors('ktp');
        $this->post('/armada/toyota-avanza-g/pesan', $this->payload(['sim' => $evil('sim.png')]))->assertSessionHasErrors('sim');
        $this->post('/armada/toyota-avanza-g/pesan', $this->payload(['ktp' => UploadedFile::fake()->create('ktp.php', 5, 'application/x-php')]))->assertSessionHasErrors('ktp');
        $this->assertSame(0, Booking::count());

        $booking = $this->book();
        $admin = $this->user('admin');
        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/setujui");
        auth()->logout();
        $this->post("/pembayaran/{$booking->access_token}", ['type' => 'down_payment', 'proof' => $evil('bukti.jpg')])->assertSessionHasErrors('proof');
        $this->post("/pembayaran/{$booking->access_token}", ['type' => 'down_payment', 'proof' => UploadedFile::fake()->create('b.exe', 5, 'application/octet-stream')])->assertSessionHasErrors('proof');
        $this->post("/pembayaran/{$booking->access_token}", ['type' => 'down_payment', 'proof' => UploadedFile::fake()->create('besar.jpg', 9000, 'image/jpeg')])->assertSessionHasErrors('proof');

        $this->actingAs($admin)->post('/admin/mobil/'.\App\Models\Car::value('id').'/foto', ['photos' => [$evil('x.jpg')]])->assertSessionHasErrors();
    }

    public function test_ktp_sim_dan_bukti_disimpan_privat_bukan_di_disk_publik(): void
    {
        $booking = $this->book();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/setujui");
        auth()->logout();
        $this->post("/pembayaran/{$booking->access_token}", ['type' => 'down_payment', 'proof' => $this->image('bukti.jpg')])->assertSessionHasNoErrors();

        $this->assertNotEmpty(Storage::disk('local')->allFiles());
        $this->assertSame([], Storage::disk('public')->allFiles(), 'Berkas sensitif tidak boleh ada di disk publik.');
        $this->assertStringNotContainsString('storage/', $this->get("/pembayaran/{$booking->access_token}")->getContent());

        // Tanpa login dan sebagai peran yang tidak berwenang: ditolak.
        $document = $booking->documents()->firstOrFail();
        $payment = $booking->payments()->firstOrFail();
        auth()->logout();
        $this->get("/admin/pemesanan/{$booking->id}/dokumen/{$document->id}")->assertRedirect('/login');
        $this->get("/admin/pembayaran/{$payment->id}/bukti")->assertRedirect('/login');
        foreach (['staff', 'driver', 'owner'] as $role) {
            $this->actingAs($this->user($role))->get("/admin/pemesanan/{$booking->id}/dokumen/{$document->id}")->assertForbidden();
            $this->get("/admin/pembayaran/{$payment->id}/bukti")->assertForbidden();
        }
    }

    public function test_dokumen_pemesanan_lain_tidak_bisa_dibuka_lewat_url_pemesanan_ini(): void
    {
        $a = $this->book(['phone' => '081111111111'], 'toyota-avanza-g');
        $b = $this->book(['phone' => '082222222222', 'start_at' => '2027-02-12T09:00', 'end_at' => '2027-02-14T09:00']);

        $this->actingAs($this->user('admin'))->get("/admin/pemesanan/{$a->id}/dokumen/{$b->documents()->first()->id}")->assertNotFound();
    }

    public function test_nama_berisi_script_selalu_di_escape(): void
    {
        $booking = $this->book(['name' => self::XSS, 'address' => self::XSS, 'pickup_location' => self::XSS]);
        $admin = $this->user('admin');
        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/setujui");
        $this->post("/admin/pemesanan/{$booking->id}/pembayaran", ['amount' => 100000, 'method' => 'cash']);

        $urls = [
            '/admin/dashboard', '/admin/pemesanan', "/admin/pemesanan/{$booking->id}", '/admin/pelanggan', '/admin/pelanggan/'.$booking->customer_id,
            '/admin/jadwal', '/admin/serah-terima', '/admin/log-aktivitas', '/notifikasi', "/admin/pemesanan/{$booking->id}/invoice",
            "/admin/pemesanan/{$booking->id}/kuitansi",
        ];

        foreach ($urls as $url) {
            $response = $this->actingAs($admin)->get($url);
            $this->assertLessThan(500, $response->getStatusCode(), $url);
            $this->assertStringNotContainsString(self::XSS, (string) $response->getContent(), "XSS lolos di {$url}");
        }

        $this->get("/admin/pemesanan/{$booking->id}")->assertSee('&lt;script&gt;', false);
        auth()->logout();
        $this->get("/pembayaran/{$booking->access_token}")->assertDontSee(self::XSS, false);
        $this->post('/cek-pemesanan', ['code' => $booking->booking_code, 'phone' => '081234567890'])->assertDontSee(self::XSS, false);
    }

    public function test_pelanggan_tidak_bisa_mengatur_harga_atau_status_lewat_form_publik(): void
    {
        $booking = $this->book([
            'total_price' => 1, 'price_per_day' => 1, 'discount_amount' => 999999, 'booking_status' => 'approved',
            'approved_by' => 1, 'approved_at' => now(), 'payment_due_at' => now(), 'access_token' => 'tebak', 'booking_code' => 'AR-HACK',
            'driver_fee_total' => 0, 'customer_id' => 999, 'car_id' => 99,
        ]);

        $this->assertSame('pending', $booking->booking_status->value);
        $this->assertSame(700000, (int) $booking->total_price);
        $this->assertSame(350000, (int) $booking->price_per_day);
        $this->assertSame(0, (int) $booking->discount_amount);
        $this->assertNull($booking->approved_by);
        $this->assertNotSame('tebak', $booking->access_token);
        $this->assertNotSame('AR-HACK', $booking->booking_code);
        $this->assertSame('toyota-avanza-g', $booking->car->slug);
    }

    public function test_token_dan_kode_booking_tidak_bisa_dipakai_untuk_pemesanan_lain(): void
    {
        $a = $this->book(['phone' => '081111111111']);
        $b = $this->book(['phone' => '082222222222', 'name' => 'Rahasia Orang Lain', 'start_at' => '2027-02-12T09:00', 'end_at' => '2027-02-14T09:00']);

        $this->get("/pembayaran/{$a->access_token}")->assertOk()->assertDontSee('Rahasia Orang Lain');
        $this->get('/pembayaran/'.$b->id)->assertNotFound();
        $this->get('/pembayaran/'.str_repeat('a', 40))->assertNotFound();
        $this->post('/cek-pemesanan', ['code' => $b->booking_code, 'phone' => '081111111111'])->assertDontSee('Rahasia Orang Lain');
        $this->assertGreaterThanOrEqual(32, strlen($a->access_token));
        $this->assertNotSame($a->access_token, $b->access_token);
    }

    public function test_sisipan_sql_pada_filter_dan_pencarian_tidak_merusak_halaman(): void
    {
        $this->book();
        $admin = $this->user('admin');
        $payload = "' OR 1=1; DROP TABLE bookings; --";

        foreach (['/admin/pemesanan?q=', '/admin/pemesanan?status=', '/admin/pelanggan?q=', '/admin/mobil?q=', '/admin/log-aktivitas?q=', '/armada?q=', '/armada?kategori=', '/armada?transmisi='] as $url) {
            $this->actingAs($admin)->get($url.urlencode($payload))->assertSuccessful();
        }

        $this->get('/laporan?dari='.urlencode($payload).'&sampai=x')->assertSuccessful();
        $this->assertSame(1, Booking::count());
    }

    public function test_akun_nonaktif_tidak_bisa_masuk_dan_sesi_aktifnya_diakhiri(): void
    {
        $staff = $this->user('staff');
        $this->post('/logout');

        $staff->update(['is_active' => false]);
        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])->assertSessionHasErrors();
        $this->assertGuest();

        $staff->update(['is_active' => true]);
        $this->post('/login', ['email' => $staff->email, 'password' => 'password']);
        $this->get('/staff/dashboard')->assertSuccessful();
        $staff->update(['is_active' => false]);
        // Permintaan sungguhan memuat ulang pengguna dari database; di tes, guard menyimpan model lama.
        app('auth')->forgetGuards();
        $this->get('/admin/pemesanan')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_percobaan_berulang_dibatasi(): void
    {
        // Login: salah password berulang.
        for ($i = 0; $i < 12; $i++) {
            $last = $this->post('/login', ['email' => 'admin@aryarental.test', 'password' => 'salah'.$i]);
        }
        $this->assertSame(429, $last->getStatusCode());

        // Pengajuan publik dan cek status.
        $this->travelTo(now()->addHour());
        for ($i = 0; $i < 7; $i++) {
            $submit = $this->post('/armada/toyota-avanza-g/pesan', $this->payload(['phone' => '08123450000'.$i]));
        }
        $this->assertSame(429, $submit->getStatusCode());

        for ($i = 0; $i < 12; $i++) {
            $check = $this->post('/cek-pemesanan', ['code' => 'AR-TEBAK'.$i, 'phone' => '081234567890']);
        }
        $this->assertSame(429, $check->getStatusCode());
    }

    public function test_peran_tidak_bisa_menaikkan_haknya_lewat_form_pengguna(): void
    {
        $this->actingAs($this->user('staff'))->post('/admin/pengguna', ['name' => 'X', 'email' => 'x@a.test', 'password' => 'rahasia123', 'role' => 'admin'])->assertForbidden();
        $this->actingAs($this->user('driver'))->put('/admin/pengguna/'.$this->user('driver')->id, ['role' => 'admin'])->assertForbidden();
        $this->assertTrue($this->user('driver')->hasRole('driver'));
        $this->assertFalse($this->user('driver')->hasRole('admin'));
        $this->assertSame(0, Customer::count());
    }
}
