<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Promo;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\BookingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Tahap 11b: log aktivitas, notifikasi internal, promo, dan testimoni. */
class ActivityNoticePromoTest extends TestCase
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

    private function promo(array $change = []): Promo
    {
        return Promo::create($change + [
            'code' => 'HEMAT10', 'title' => 'Hemat 10', 'discount_type' => 'percent', 'discount_value' => 10,
            'starts_at' => '2027-01-01', 'ends_at' => '2027-01-31', 'is_active' => true,
        ]);
    }

    /** Pesanan dari website: 2 hari, tarif Avanza dari seeder. */
    private function pesan(array $change = [])
    {
        return $this->post('/armada/toyota-avanza-g/pesan', $change + [
            'name' => 'Budi', 'phone' => '081234567890', 'address' => 'Kudus', 'rental_type' => 'self_drive',
            'start_at' => '2027-01-12T09:00', 'end_at' => '2027-01-14T09:00',
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ]);
    }

    // ---- Log aktivitas ----

    public function test_seeder_tidak_memenuhi_log(): void
    {
        $this->assertSame(0, ActivityLog::count());
    }

    public function test_perubahan_harga_tercatat_dengan_nilai_lama_dan_baru(): void
    {
        $car = Car::where('slug', 'toyota-avanza-g')->firstOrFail();
        $old = (int) $car->price_per_day;
        $this->actingAs($this->user('admin'))->put('/admin/harga', ['prices' => [$car->id => $old + 50000], 'driver_fee' => 150000])->assertSessionHasNoErrors();

        $log = ActivityLog::where('action', 'car.updated')->firstOrFail();
        $this->assertSame($this->user('admin')->id, $log->user_id);
        $this->assertStringContainsString('harga/hari '.$old.' → '.($old + 50000), $log->description);
    }

    public function test_kata_sandi_tidak_pernah_ditulis_ke_log(): void
    {
        $this->actingAs($this->user('admin'));
        $driver = $this->user('driver');
        $driver->update(['password' => 'RahasiaBaru123!']);

        $log = ActivityLog::where('action', 'user.updated')->firstOrFail();
        $this->assertStringContainsString('password diubah', $log->description);
        $this->assertStringNotContainsString('RahasiaBaru123', $log->description);
        $this->assertStringNotContainsString('$2y$', $log->description);
    }

    public function test_pemesanan_dan_persetujuan_tercatat(): void
    {
        $this->pesan()->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();

        $created = ActivityLog::where('action', 'booking.pending')->firstOrFail();
        $this->assertNull($created->user_id);
        $this->assertStringContainsString($booking->booking_code, $created->description);

        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
        $approved = ActivityLog::where('action', 'booking.approved')->firstOrFail();
        $this->assertSame($this->user('admin')->id, $approved->user_id);
        $this->assertStringContainsString('Menunggu', $approved->description);
    }

    public function test_login_berhasil_dan_gagal_tercatat(): void
    {
        $this->post('/login', ['email' => 'admin@aryarental.test', 'password' => 'salah-banget'])->assertSessionHasErrors();
        $failed = ActivityLog::where('action', 'auth.failed')->firstOrFail();
        $this->assertStringContainsString('admin@aryarental.test', $failed->description);
        $this->assertStringNotContainsString('salah-banget', $failed->description);

        $this->post('/login', ['email' => 'admin@aryarental.test', 'password' => 'password']);
        $this->assertSame(1, ActivityLog::where('action', 'auth.login')->count());
    }

    public function test_halaman_log_hanya_admin_dan_bisa_disaring(): void
    {
        $this->actingAs($this->user('admin'));
        Car::where('slug', 'toyota-avanza-g')->firstOrFail()->update(['price_per_day' => 777000]);
        $this->promo();

        $this->get('/admin/log-aktivitas')->assertOk()->assertSee('777000')->assertSee('HEMAT10');
        $this->get('/admin/log-aktivitas?type=promo')->assertOk()->assertSee('HEMAT10')->assertDontSee('777000');
        $this->get('/admin/log-aktivitas?q=777000')->assertOk()->assertSee('777000')->assertDontSee('HEMAT10');
        $this->get('/admin/log-aktivitas?type=ngawur')->assertSessionHasErrors('type');

        foreach (['staff', 'driver', 'owner'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/log-aktivitas')->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->get('/admin/log-aktivitas')->assertRedirect('/login');
    }

    // ---- Notifikasi ----

    public function test_pesanan_baru_memberi_tahu_yang_berhak_menyetujui(): void
    {
        $this->pesan()->assertSessionHasNoErrors();

        $this->assertSame(1, $this->user('admin')->unreadNotifications()->count());
        $this->assertSame(0, $this->user('driver')->notifications()->count());
        $this->assertSame(0, $this->user('owner')->notifications()->count());
        $this->assertSame(0, $this->user('staff')->notifications()->count());

        $note = $this->user('admin')->notifications()->first();
        $this->assertStringContainsString(Booking::firstOrFail()->booking_code, $note->data['title']);
    }

    public function test_pesanan_oleh_admin_tidak_memberi_tahu_siapa_pun(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/pemesanan/baru', [
            'car_id' => Car::where('slug', 'toyota-avanza-g')->value('id'), 'source' => 'walk_in', 'name' => 'Sari', 'phone' => '081299990000',
            'address' => 'Jepara', 'rental_type' => 'with_driver', 'start_at' => '2027-01-10T09:00', 'end_at' => '2027-01-11T09:00',
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, \Illuminate\Notifications\DatabaseNotification::count());
    }

    public function test_bukti_bayar_memberi_tahu_pemeriksa_pembayaran(): void
    {
        $this->pesan();
        $booking = Booking::firstOrFail();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();

        $this->post("/pembayaran/{$booking->access_token}", ['type' => 'down_payment', 'proof' => UploadedFile::fake()->create('bukti.jpg', 10, 'image/jpeg')])
            ->assertSessionHasNoErrors();

        $titles = $this->user('admin')->notifications->pluck('data.title')->implode('|');
        $this->assertStringContainsString('Bukti pembayaran baru '.$booking->booking_code, $titles);
    }

    public function test_membuka_pemberitahuan_menandai_dibaca_dan_hanya_milik_sendiri(): void
    {
        $this->pesan();
        $note = $this->user('admin')->notifications()->firstOrFail();

        // Akun lain tidak bisa membukanya.
        $this->actingAs($this->user('staff'))->post("/notifikasi/{$note->id}/buka")->assertNotFound();
        $this->assertNull($note->fresh()->read_at);

        $this->actingAs($this->user('admin'))->get('/notifikasi')->assertOk()->assertSee('Pemesanan baru');
        $this->post("/notifikasi/{$note->id}/buka")->assertRedirect(url('/admin/pemesanan/'.Booking::firstOrFail()->id));
        $this->assertNotNull($note->fresh()->read_at);
        $this->assertSame(0, $this->user('admin')->unreadNotifications()->count());
    }

    public function test_alamat_luar_tidak_diikuti_dan_tandai_semua_dibaca(): void
    {
        $admin = $this->user('admin');
        \App\Support\Notice::toUser($admin->id, 'Palsu', 'Isi', 'https://jahat.example/login');
        \App\Support\Notice::toUser($admin->id, 'Dua', 'Isi', url('/admin/dashboard'));
        $note = $admin->notifications()->where('data->title', 'Palsu')->firstOrFail();

        $this->actingAs($admin)->post("/notifikasi/{$note->id}/buka")->assertRedirect(route('notifications.index'));

        $this->post('/notifikasi/baca-semua')->assertSessionHasNoErrors();
        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_penugasan_sopir_memberi_tahu_sopir_dan_penolakan_memberi_tahu_admin(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/pengguna', [
            'name' => 'Joko', 'email' => 'joko@aryarental.test', 'phone' => '0812 0000 1111', 'password' => 'rahasia123',
            'role' => 'driver', 'is_active' => 1, 'license_number' => 'SIM-JOKO', 'license_expires_at' => '2029-01-01', 'driver_status' => 'active',
        ])->assertSessionHasNoErrors();
        $joko = User::where('email', 'joko@aryarental.test')->firstOrFail();

        $this->pesan(['rental_type' => 'with_driver']);
        $booking = Booking::firstOrFail();
        $this->actingAs($this->user('admin'))->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
        $this->post("/admin/pemesanan/{$booking->id}/sopir", ['driver_id' => $joko->id])->assertSessionHasNoErrors();

        $this->assertStringContainsString('Tugas baru', $joko->notifications()->firstOrFail()->data['title']);

        $task = \App\Models\DriverAssignment::firstOrFail();
        $this->actingAs($joko)->post("/driver/tugas/{$task->id}/tolak", ['reason' => 'Ada acara'])->assertSessionHasNoErrors();
        $titles = $this->user('admin')->notifications->pluck('data.title')->implode('|');
        $this->assertStringContainsString('Tugas ditolak sopir', $titles);
    }

    public function test_lonceng_menampilkan_jumlah_belum_dibaca(): void
    {
        $this->pesan();

        $this->actingAs($this->user('admin'))->get('/admin/dashboard')->assertOk()->assertSee('1 belum dibaca');
        $this->actingAs($this->user('owner'))->get('/owner/dashboard')->assertOk()->assertDontSee('belum dibaca');
    }

    // ---- Promo ----

    public function test_admin_mengelola_promo_dan_validasinya(): void
    {
        $this->actingAs($this->user('admin'));
        $data = ['code' => 'akhir-tahun', 'title' => 'Akhir tahun', 'discount_type' => 'percent', 'discount_value' => 15,
            'starts_at' => '2027-01-01', 'ends_at' => '2027-01-31', 'is_active' => 1];

        $this->post('/admin/promo', $data)->assertSessionHasNoErrors();
        $promo = Promo::firstOrFail();
        $this->assertSame('AKHIR-TAHUN', $promo->code);

        $this->post('/admin/promo', $data)->assertSessionHasErrors('code');
        $this->post('/admin/promo', ['code' => 'X Y!'] + $data)->assertSessionHasErrors('code');
        $this->post('/admin/promo', ['code' => 'BIGPCT', 'discount_value' => 101] + $data)->assertSessionHasErrors('discount_value');
        $this->post('/admin/promo', ['code' => 'TERBALIK', 'ends_at' => '2026-12-01'] + $data)->assertSessionHasErrors('ends_at');
        $this->post('/admin/promo', ['code' => 'POTONG', 'discount_type' => 'fixed', 'discount_value' => 250000] + $data)->assertSessionHasNoErrors();

        $this->put("/admin/promo/{$promo->id}", ['title' => 'Judul baru'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('Judul baru', $promo->fresh()->title);
        $this->get('/admin/promo')->assertOk()->assertSee('AKHIR-TAHUN')->assertSee('Diskon 15%')->assertSee('Potongan Rp250.000');
        $this->delete("/admin/promo/{$promo->id}")->assertSessionHasNoErrors();
        $this->assertSame(1, Promo::count());
    }

    public function test_promo_dan_testimoni_hanya_untuk_admin(): void
    {
        $promo = $this->promo();
        $testimonial = Testimonial::create(['customer_name' => 'Rina', 'content' => 'Mantap', 'rating' => 5, 'is_published' => true]);

        foreach (['staff', 'driver', 'owner'] as $role) {
            $this->actingAs($this->user($role));
            $this->get('/admin/promo')->assertForbidden();
            $this->post('/admin/promo', [])->assertForbidden();
            $this->delete("/admin/promo/{$promo->id}")->assertForbidden();
            $this->get('/admin/testimoni')->assertForbidden();
            $this->patch("/admin/testimoni/{$testimonial->id}/tayang")->assertForbidden();
            $this->delete("/admin/testimoni/{$testimonial->id}")->assertForbidden();
        }

        $this->assertSame(1, Promo::count());
        $this->assertTrue($testimonial->fresh()->is_published);
    }

    public function test_landing_hanya_menampilkan_promo_yang_berlaku(): void
    {
        $this->promo(['code' => 'AKTIF1', 'title' => 'Promo aktif']);
        $this->promo(['code' => 'LEWAT1', 'title' => 'Promo lewat', 'starts_at' => '2026-11-01', 'ends_at' => '2026-12-01']);
        $this->promo(['code' => 'MATI01', 'title' => 'Promo mati', 'is_active' => false]);
        $this->promo(['code' => 'NANTI1', 'title' => 'Promo nanti', 'starts_at' => '2027-02-01', 'ends_at' => '2027-02-28']);

        $this->get('/')->assertOk()->assertSee('Promo aktif')->assertSee('AKTIF1')->assertSee('Diskon 10%')
            ->assertDontSee('Promo lewat')->assertDontSee('Promo mati')->assertDontSee('Promo nanti');
    }

    public function test_promo_persen_memotong_tarif_mobil_saja(): void
    {
        $this->promo();
        $this->pesan(['rental_type' => 'with_driver', 'promo_code' => ' hemat10 ', 'ktp' => null, 'sim' => null])->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();

        $rent = (int) $booking->price_per_day * 2;
        $this->assertSame(intdiv($rent * 10, 100), (int) $booking->discount_amount);
        $this->assertSame($rent + (int) $booking->driver_fee_total - (int) $booking->discount_amount, (int) $booking->total_price);
        $this->assertSame('HEMAT10', $booking->promo_code);
        $this->assertGreaterThan(0, (int) $booking->driver_fee_total);

        $this->actingAs($this->user('admin'))->get("/admin/pemesanan/{$booking->id}")->assertOk()->assertSee('HEMAT10');
    }

    public function test_promo_tetap_tidak_melebihi_tarif_mobil(): void
    {
        $this->promo(['code' => 'BESAR', 'discount_type' => 'fixed', 'discount_value' => 99000000]);
        $this->pesan(['promo_code' => 'BESAR'])->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();

        $this->assertSame((int) $booking->price_per_day * 2, (int) $booking->discount_amount);
        $this->assertSame(0, (int) $booking->total_price);
    }

    public function test_kode_promo_salah_atau_lewat_menolak_pesanan(): void
    {
        $this->promo(['code' => 'LEWAT1', 'starts_at' => '2026-11-01', 'ends_at' => '2026-12-01']);
        $this->promo(['code' => 'MATI01', 'is_active' => false]);

        foreach (['TIDAKADA', 'LEWAT1', 'MATI01'] as $code) {
            $this->pesan(['promo_code' => $code])->assertSessionHasErrors('promo_code');
        }

        $this->assertSame(0, Booking::count());
        // Berkas yang sempat diunggah ikut dibuang.
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_tanpa_kode_promo_harga_tidak_berubah_dan_promo_dihapus_tidak_mengubah_pesanan(): void
    {
        $this->pesan()->assertSessionHasNoErrors();
        $plain = Booking::firstOrFail();
        $this->assertSame(0, (int) $plain->discount_amount);
        $this->assertNull($plain->promo_code);

        $promo = $this->promo();
        $this->pesan(['promo_code' => 'HEMAT10', 'start_at' => '2027-01-20T09:00', 'end_at' => '2027-01-22T09:00'])->assertSessionHasNoErrors();
        $withPromo = Booking::latest('id')->firstOrFail();
        $discount = (int) $withPromo->discount_amount;

        $promo->delete();
        $withPromo->refresh();
        $this->assertSame($discount, (int) $withPromo->discount_amount);
        $this->assertSame('HEMAT10', $withPromo->promo_code);
        $this->assertNull($withPromo->promo_id);
    }

    public function test_admin_bisa_memakai_kode_promo_di_form_pemesanan(): void
    {
        $this->promo();
        $this->actingAs($this->user('admin'))->post('/admin/pemesanan/baru', [
            'car_id' => Car::where('slug', 'toyota-avanza-g')->value('id'), 'source' => 'whatsapp', 'name' => 'Sari', 'phone' => '081299990000',
            'address' => 'Jepara', 'rental_type' => 'with_driver', 'start_at' => '2027-01-10T09:00', 'end_at' => '2027-01-11T09:00',
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi', 'promo_code' => 'HEMAT10',
        ])->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $this->assertSame('HEMAT10', $booking->promo_code);
        $this->assertGreaterThan(0, (int) $booking->discount_amount);
    }

    public function test_perpanjangan_tidak_menghapus_potongan_promo(): void
    {
        $this->promo();
        $this->pesan(['promo_code' => 'HEMAT10', 'rental_type' => 'with_driver'])->assertSessionHasNoErrors();
        $booking = Booking::firstOrFail();
        $discount = (int) $booking->discount_amount;
        $admin = $this->user('admin');

        $this->actingAs($admin)->post("/admin/pemesanan/{$booking->id}/setujui")->assertSessionHasNoErrors();
        app(BookingService::class)->extend($booking->fresh(), $admin, Carbon::parse('2027-01-15 09:00'));

        $booking->refresh();
        $this->assertSame($discount, (int) $booking->discount_amount);
        $this->assertSame(((int) $booking->price_per_day + (int) $booking->driver_fee_per_day) * 3 - $discount, (int) $booking->total_price);
    }

    // ---- Testimoni ----

    public function test_admin_mengelola_testimoni_dan_hanya_yang_tayang_terlihat(): void
    {
        $this->actingAs($this->user('admin'));
        $this->post('/admin/testimoni', ['customer_name' => 'Rina', 'content' => 'Mobil bersih dan tepat waktu', 'rating' => 4, 'is_published' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/testimoni', ['customer_name' => 'Doni', 'content' => 'Draf belum tayang', 'rating' => 5])->assertSessionHasNoErrors();

        $this->post('/admin/testimoni', ['customer_name' => 'X', 'content' => 'Ok', 'rating' => 6])->assertSessionHasErrors('rating');
        $this->post('/admin/testimoni', ['customer_name' => '', 'content' => 'Ok', 'rating' => 5])->assertSessionHasErrors('customer_name');
        $this->post('/admin/testimoni', ['customer_name' => 'X', 'content' => str_repeat('a', 401), 'rating' => 5])->assertSessionHasErrors('content');

        $this->get('/')->assertOk()->assertSee('Mobil bersih dan tepat waktu')->assertSee('4 dari 5 bintang')->assertDontSee('Draf belum tayang');

        $draft = Testimonial::where('customer_name', 'Doni')->firstOrFail();
        $this->patch("/admin/testimoni/{$draft->id}/tayang")->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Draf belum tayang');

        $this->put("/admin/testimoni/{$draft->id}", ['customer_name' => 'Doni', 'content' => 'Sudah diubah', 'rating' => 3, 'is_published' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Sudah diubah', $draft->fresh()->content);

        $this->delete("/admin/testimoni/{$draft->id}")->assertSessionHasNoErrors();
        $this->assertSame(1, Testimonial::count());
    }

    public function test_isi_testimoni_dan_promo_di_halaman_publik_di_escape(): void
    {
        Testimonial::create(['customer_name' => '<b>Bold</b>', 'content' => '<script>alert(1)</script>', 'rating' => 5, 'is_published' => true]);
        $this->promo(['title' => '<img src=x onerror=alert(1)>']);

        $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x onerror', false);
    }
}
