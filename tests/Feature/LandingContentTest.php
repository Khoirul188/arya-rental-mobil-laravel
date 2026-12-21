<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Tahap 11c: gambar promo, foto testimoni, Ketentuan Rental, dan FAQ di landing page. */
class LandingContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2027-01-10 08:00'));
    }

    private function admin(): User
    {
        return User::where('email', 'admin@aryarental.test')->firstOrFail();
    }

    private function promoData(array $change = []): array
    {
        return $change + ['code' => 'HEMAT10', 'title' => 'Hemat 10', 'discount_type' => 'percent', 'discount_value' => 10,
            'starts_at' => '2027-01-01', 'ends_at' => '2027-01-31', 'is_active' => 1];
    }

    private function image(string $name = 'promo.jpg', int $kb = 50)
    {
        return UploadedFile::fake()->image($name, 300, 200)->size($kb);
    }

    // ---- Gambar promo ----

    public function test_gambar_promo_tampil_di_landing_dan_diganti_serta_dihapus(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/promo', $this->promoData(['image' => $this->image()]))->assertSessionHasNoErrors();
        $promo = Promo::firstOrFail();
        $first = $promo->image_path;

        $this->assertStringStartsWith('promos/', $first);
        Storage::disk('public')->assertExists($first);
        $this->get('/')->assertOk()->assertSee('storage/'.$first, false)->assertDontSee('promo-fallback');

        // Diganti: berkas lama dibuang.
        $this->put("/admin/promo/{$promo->id}", $this->promoData(['image' => $this->image('baru.png')]))->assertSessionHasNoErrors();
        $second = $promo->fresh()->image_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        // Disimpan tanpa memilih gambar baru: gambar tetap.
        $this->put("/admin/promo/{$promo->id}", $this->promoData(['title' => 'Judul lain']))->assertSessionHasNoErrors();
        $this->assertSame($second, $promo->fresh()->image_path);

        // Dihapus lewat kotak centang.
        $this->put("/admin/promo/{$promo->id}", $this->promoData(['remove_image' => 1]))->assertSessionHasNoErrors();
        $this->assertNull($promo->fresh()->image_path);
        Storage::disk('public')->assertMissing($second);
        $this->get('/')->assertSee('promo-fallback');
    }

    public function test_menghapus_promo_membuang_gambarnya(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/promo', $this->promoData(['image' => $this->image()]))->assertSessionHasNoErrors();
        $promo = Promo::firstOrFail();
        $path = $promo->image_path;

        $this->delete("/admin/promo/{$promo->id}")->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_unggahan_promo_yang_bukan_gambar_atau_terlalu_besar_ditolak(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/promo', $this->promoData(['image' => UploadedFile::fake()->create('virus.php', 5, 'application/x-php')]))->assertSessionHasErrors('image');
        $this->post('/admin/promo', $this->promoData(['image' => UploadedFile::fake()->create('dokumen.pdf', 5, 'application/pdf')]))->assertSessionHasErrors('image');
        $this->post('/admin/promo', $this->promoData(['image' => $this->image('besar.jpg', 3000)]))->assertSessionHasErrors('image');
        $this->assertSame(0, Promo::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    // ---- Foto testimoni ----

    public function test_foto_testimoni_tampil_dan_tanpa_foto_memakai_avatar(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/testimoni', ['customer_name' => 'Rina', 'content' => 'Mantap sekali', 'rating' => 5, 'is_published' => 1, 'photo' => $this->image('rina.jpg')])->assertSessionHasNoErrors();
        $this->post('/admin/testimoni', ['customer_name' => 'Doni', 'content' => 'Cepat dan ramah', 'rating' => 4, 'is_published' => 1])->assertSessionHasNoErrors();

        $rina = Testimonial::where('customer_name', 'Rina')->firstOrFail();
        $this->assertStringStartsWith('testimonials/', $rina->photo_path);
        $this->assertNull(Testimonial::where('customer_name', 'Doni')->value('photo_path'));

        $this->get('/')->assertOk()
            ->assertSee('storage/'.$rina->photo_path, false)
            ->assertSee('alt="Foto Rina"', false)
            ->assertSee('aria-label="Avatar Doni"', false)
            ->assertDontSee('aria-label="Avatar Rina"', false);
    }

    public function test_foto_testimoni_diganti_dihapus_dan_dibuang_saat_testimoni_dihapus(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/testimoni', ['customer_name' => 'Rina', 'content' => 'Mantap', 'rating' => 5, 'photo' => $this->image('a.jpg')])->assertSessionHasNoErrors();
        $t = Testimonial::firstOrFail();
        $first = $t->photo_path;

        $this->put("/admin/testimoni/{$t->id}", ['customer_name' => 'Rina', 'content' => 'Mantap', 'rating' => 5, 'photo' => $this->image('b.png')])->assertSessionHasNoErrors();
        $second = $t->fresh()->photo_path;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->put("/admin/testimoni/{$t->id}", ['customer_name' => 'Rina', 'content' => 'Mantap', 'rating' => 5, 'remove_photo' => 1])->assertSessionHasNoErrors();
        $this->assertNull($t->fresh()->photo_path);
        Storage::disk('public')->assertMissing($second);

        $this->put("/admin/testimoni/{$t->id}", ['customer_name' => 'Rina', 'content' => 'Mantap', 'rating' => 5, 'photo' => $this->image('c.jpg')]);
        $path = $t->fresh()->photo_path;
        $this->delete("/admin/testimoni/{$t->id}")->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_foto_testimoni_bukan_gambar_ditolak(): void
    {
        $this->actingAs($this->admin())->post('/admin/testimoni', ['customer_name' => 'X', 'content' => 'Ok', 'rating' => 5, 'photo' => UploadedFile::fake()->create('x.html', 5, 'text/html')])
            ->assertSessionHasErrors('photo');
        $this->assertSame(0, Testimonial::count());
    }

    // ---- Ketentuan ----

    public function test_landing_menampilkan_ketentuan_contoh_awal_dan_aturan_dari_pengaturan(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Ketentuan Umum Rental Mobil')->assertSee('Syarat Sewa Lepas Kunci')->assertSee('Syarat Sewa Dengan Sopir')
            ->assertSee('Termasuk')->assertSee('Tidak termasuk')->assertSee('Dokumen yang dibutuhkan')
            ->assertSee('Foto SIM A yang masih berlaku')
            ->assertSee('bayar DP minimal 30%');

        Setting::updateOrCreate(['key' => 'dp_percent'], ['value' => '45']);
        Setting::updateOrCreate(['key' => 'late_fee_percent'], ['value' => '15']);
        Setting::updateOrCreate(['key' => 'guarantee_required'], ['value' => '1']);

        $this->get('/')->assertSee('bayar DP minimal 45%')->assertSee('denda 15% dari tarif harian per jam')->assertSee('memerlukan jaminan saat serah terima');
    }

    public function test_admin_mengubah_ketentuan_dan_daftar_kosong_disembunyikan(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/ketentuan')->assertOk()->assertSee('Foto SIM A yang masih berlaku')->assertSee('bayar DP minimal');

        $data = [
            'terms_self_drive_included' => "Mobil bersih\nAsuransi dasar",
            'terms_self_drive_excluded' => '',
            'terms_self_drive_location' => 'Garasi Arya',
            'terms_self_drive_documents' => 'KTP asli',
            'terms_with_driver_included' => 'Sopir ramah',
            'terms_with_driver_excluded' => 'Tol',
            'terms_with_driver_location' => 'Jemput di rumah',
            'terms_with_driver_documents' => 'Tidak ada',
        ];
        $this->put('/admin/ketentuan', $data)->assertSessionHasNoErrors();

        $page = $this->get('/')->assertOk()->assertSee('Mobil bersih')->assertSee('Asuransi dasar')->assertSee('Garasi Arya')->assertDontSee('Foto SIM A yang masih berlaku');
        // Daftar Tidak termasuk lepas kunci dikosongkan, jadi tidak tampil. Daftar dengan sopir tetap tampil.
        $this->assertStringNotContainsString('Denda tilang', $page->getContent());
        $this->assertStringContainsString('Tol', $page->getContent());

        $this->put('/admin/ketentuan', ['terms_self_drive_included' => str_repeat('a', 1001)] + $data)->assertSessionHasErrors('terms_self_drive_included');
    }

    public function test_isi_ketentuan_di_escape_dan_dibatasi_12_butir(): void
    {
        $this->actingAs($this->admin());
        $items = collect(range(1, 15))->map(fn ($n) => "Butir nomor {$n}")->implode("\n");
        $this->put('/admin/ketentuan', ['terms_self_drive_included' => "<script>alert(1)</script>\n".$items])->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->getContent();
        $this->assertStringContainsString('Butir nomor 11', $html);
        $this->assertStringNotContainsString('Butir nomor 12', $html);
    }

    // ---- FAQ ----

    public function test_faq_awal_dari_migration_tampil_sebagai_accordion(): void
    {
        $this->assertGreaterThanOrEqual(8, Faq::count());

        $this->get('/')->assertOk()->assertSee('Frequently Asked Questions')
            ->assertSee('Apakah saya perlu membuat akun untuk memesan?')->assertSee('<details class="faq-item">', false);
    }

    public function test_admin_mengelola_faq_dan_urutannya(): void
    {
        $this->actingAs($this->admin());
        Faq::query()->delete();

        $this->post('/admin/faq', ['question' => 'Pertanyaan B', 'answer' => "Jawaban B\nbaris dua", 'sort_order' => 2, 'is_published' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/faq', ['question' => 'Pertanyaan A', 'answer' => 'Jawaban A', 'sort_order' => 1, 'is_published' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/faq', ['question' => 'Pertanyaan C', 'answer' => 'Jawaban C'])->assertSessionHasNoErrors();
        $this->post('/admin/faq', ['question' => '', 'answer' => 'x'])->assertSessionHasErrors('question');
        $this->post('/admin/faq', ['question' => 'x', 'answer' => str_repeat('a', 1001)])->assertSessionHasErrors('answer');

        $html = $this->get('/')->getContent();
        $this->assertLessThan(strpos($html, 'Pertanyaan B'), strpos($html, 'Pertanyaan A'));
        $this->assertStringNotContainsString('Pertanyaan C', $html); // tidak ditayangkan
        $this->assertStringContainsString('Jawaban B<br />', $html);

        $c = Faq::where('question', 'Pertanyaan C')->firstOrFail();
        $this->assertSame(3, $c->sort_order);
        $this->put("/admin/faq/{$c->id}", ['question' => 'Pertanyaan C', 'answer' => 'Jawaban C', 'sort_order' => 0, 'is_published' => 1])->assertSessionHasNoErrors();
        $html = $this->get('/')->getContent();
        $this->assertLessThan(strpos($html, 'Pertanyaan A'), strpos($html, 'Pertanyaan C'));

        $this->delete("/admin/faq/{$c->id}")->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('Pertanyaan C');
    }

    public function test_tanpa_faq_tayang_bagian_faq_tidak_muncul_dan_isinya_di_escape(): void
    {
        Faq::query()->delete();
        $this->get('/')->assertOk()->assertDontSee('Frequently Asked Questions');

        Faq::create(['question' => '<b>Tebal</b>', 'answer' => '<script>alert(1)</script>', 'sort_order' => 1, 'is_published' => true]);
        $this->get('/')->assertSee('Frequently Asked Questions')->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<b>Tebal</b>', false);
    }

    public function test_ketentuan_dan_faq_hanya_untuk_admin_dan_tercatat_di_log(): void
    {
        $faq = Faq::firstOrFail();

        foreach (['staff', 'driver', 'owner'] as $role) {
            $this->actingAs(User::where('email', "{$role}@aryarental.test")->firstOrFail());
            $this->get('/admin/faq')->assertForbidden();
            $this->post('/admin/faq', ['question' => 'x', 'answer' => 'y'])->assertForbidden();
            $this->delete("/admin/faq/{$faq->id}")->assertForbidden();
            $this->get('/admin/ketentuan')->assertForbidden();
            $this->put('/admin/ketentuan', [])->assertForbidden();
        }

        $this->actingAs($this->admin())->put("/admin/faq/{$faq->id}", ['question' => 'Judul baru FAQ', 'answer' => 'Jawaban', 'sort_order' => 1, 'is_published' => 1])->assertSessionHasNoErrors();
        $this->get('/admin/log-aktivitas?type=faq')->assertOk()->assertSee('Mengubah FAQ');
    }
}
