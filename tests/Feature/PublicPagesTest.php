<?php

namespace Tests\Feature;

use App\Models\Car;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\PublicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([MasterDataSeeder::class, PublicSeeder::class]);
    }

    public function test_semua_halaman_publik_bisa_dibuka(): void
    {
        foreach (['/', '/armada', '/armada/toyota-avanza-g', '/cek-pemesanan'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_mobil_nonaktif_tidak_ditampilkan(): void
    {
        Car::where('slug', 'toyota-avanza-g')->update(['status' => 'inactive']);

        $this->get('/armada')->assertDontSee('Toyota Avanza G');
        $this->get('/armada/toyota-avanza-g')->assertNotFound();
    }

    public function test_filter_kategori(): void
    {
        $this->get('/armada?kategori=suv')
            ->assertSee('Toyota Fortuner')
            ->assertDontSee('Honda Brio Satya');
    }

    public function test_jadwal_di_masa_lalu_ditolak(): void
    {
        $this->get('/armada?mulai=2020-01-01T09:00&selesai=2020-01-02T09:00')
            ->assertSee('Jadwal mulai paling cepat 2 jam dari sekarang.');
    }

    public function test_jadwal_selesai_harus_setelah_mulai(): void
    {
        $start = now()->addDays(2)->format('Y-m-d\TH:i');
        $end = now()->addDay()->format('Y-m-d\TH:i');

        $this->get("/armada?mulai={$start}&selesai={$end}")
            ->assertSee('Jadwal selesai harus lebih akhir dari jadwal mulai.');
    }
}
