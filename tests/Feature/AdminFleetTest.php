<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminFleetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    private function akun(string $role): User
    {
        return User::where('email', $role.'@aryarental.test')->firstOrFail();
    }

    private function mobil(string $slug = 'toyota-avanza-g'): Car
    {
        return Car::where('slug', $slug)->firstOrFail();
    }

    private function dataMobil(array $ubah = []): array
    {
        return array_merge([
            'category_id' => Category::firstOrFail()->id,
            'name' => 'Daihatsu Xenia',
            'brand' => 'Daihatsu',
            'model' => 'Xenia',
            'license_plate' => 'k 9999  zz',
            'year' => 2024, 'odometer' => 12000,
            'transmission' => 'manual',
            'fuel_type' => 'bensin',
            'passenger_capacity' => 7,
            'price_per_day' => 325000,
            'status' => 'active',
            'features' => 'AC, Audio , ',
        ], $ubah);
    }

    public function test_admin_bisa_membuka_semua_halaman(): void
    {
        $this->actingAs($this->akun('admin'));
        $category = Category::firstOrFail();

        foreach ([
            '/admin/dashboard', '/admin/dashboard?q=avanza&status=active', '/admin/mobil', '/admin/mobil?terhapus=1',
            '/admin/mobil/create', '/admin/mobil/'.$this->mobil()->id.'/edit', '/admin/kategori',
            '/admin/kategori/'.$category->id.'/edit', '/admin/harga',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_peran_lain_ditolak(): void
    {
        foreach (['staff', 'driver', 'owner'] as $role) {
            $this->actingAs($this->akun($role));
            $this->get('/admin/mobil')->assertForbidden();
            $this->post('/admin/mobil', $this->dataMobil())->assertForbidden();
            $this->get("/{$role}/dashboard")->assertOk();
        }

        $this->assertDatabaseMissing('cars', ['name' => 'Daihatsu Xenia']);
    }

    public function test_tambah_mobil_beserta_foto(): void
    {
        $this->actingAs($this->akun('admin'))
            ->post('/admin/mobil', $this->dataMobil([
                'photos' => [
                    UploadedFile::fake()->create('depan.jpg', 100, 'image/jpeg'),
                    UploadedFile::fake()->create('samping.png', 100, 'image/png'),
                ],
            ]))
            ->assertSessionHasNoErrors();

        $car = $this->mobil('daihatsu-xenia');
        $this->assertSame('K 9999 ZZ', $car->license_plate);
        $this->assertSame(['AC', 'Audio'], $car->features);
        $this->assertSame(2, $car->images()->count());
        $this->assertSame(1, $car->images()->where('is_primary', true)->count());
        Storage::disk('public')->assertExists($car->images()->first()->image_path);

        // Langsung tampil di website publik.
        $this->get('/armada')->assertSee('Daihatsu Xenia')->assertSee('storage/cars/');
    }

    public function test_plat_kembar_dan_data_salah_ditolak(): void
    {
        $this->actingAs($this->akun('admin'))
            ->post('/admin/mobil', $this->dataMobil([
                'license_plate' => ' k 1002  xx ',
                'price_per_day' => 0,
                'status' => 'hilang',
                'photos' => [UploadedFile::fake()->create('virus.php', 10, 'application/x-php')],
            ]))
            ->assertSessionHasErrors(['license_plate', 'price_per_day', 'status', 'photos.0']);

        $this->assertDatabaseMissing('cars', ['name' => 'Daihatsu Xenia']);
    }

    public function test_ubah_mobil_tidak_mengubah_slug(): void
    {
        $car = $this->mobil();

        $this->actingAs($this->akun('admin'))
            ->put("/admin/mobil/{$car->id}", $this->dataMobil([
                'name' => 'Avanza Baru', 'license_plate' => $car->license_plate, 'status' => 'maintenance',
            ]))
            ->assertSessionHasNoErrors();

        $car->refresh();
        $this->assertSame('toyota-avanza-g', $car->slug);
        $this->assertSame('Avanza Baru', $car->name);
        $this->get('/armada')->assertDontSee('Avanza Baru');
    }

    public function test_hapus_dan_pulihkan_mobil(): void
    {
        $car = $this->mobil();
        $this->actingAs($this->akun('admin'));

        $this->delete("/admin/mobil/{$car->id}");
        $this->assertSoftDeleted($car);
        $this->get('/armada')->assertDontSee('Toyota Avanza G');

        $this->post("/admin/mobil/{$car->id}/pulihkan");
        $this->assertNotSoftDeleted($car);
    }

    public function test_mobil_dengan_pemesanan_berjalan_tidak_bisa_dihapus(): void
    {
        $car = $this->mobil();
        $customer = Customer::create(['name' => 'Budi', 'phone' => '081234567890', 'address' => 'Kudus']);
        $car->bookings()->create([
            'booking_code' => 'TEST0001', 'access_token' => str_repeat('a', 64), 'customer_id' => $customer->id,
            'rental_type' => 'self_drive', 'start_at' => now()->addDay(), 'end_at' => now()->addDays(2),
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi', 'total_days' => 1,
            'price_per_day' => 350000, 'total_price' => 350000, 'booking_status' => 'pending',
        ]);

        $this->actingAs($this->akun('admin'))->delete("/admin/mobil/{$car->id}")->assertSessionHasErrors('car');

        $this->assertNotSoftDeleted($car);
    }

    public function test_ganti_dan_hapus_foto(): void
    {
        $car = $this->mobil();
        $this->actingAs($this->akun('admin'));

        $this->post("/admin/mobil/{$car->id}/foto", ['photos' => [
            UploadedFile::fake()->create('a.jpg', 50, 'image/jpeg'),
            UploadedFile::fake()->create('b.jpg', 50, 'image/jpeg'),
        ]])->assertSessionHasNoErrors();

        [$first, $second] = $car->images()->orderBy('sort_order')->get();

        $this->put("/admin/mobil/{$car->id}/foto/{$second->id}");
        $this->assertTrue($second->refresh()->is_primary);
        $this->assertFalse($first->refresh()->is_primary);

        $this->delete("/admin/mobil/{$car->id}/foto/{$second->id}");
        Storage::disk('public')->assertMissing($second->image_path);
        $this->assertTrue($first->refresh()->is_primary);

        // Foto milik mobil lain tidak bisa diutak-atik lewat URL.
        $other = $this->mobil('honda-brio-satya');
        $this->delete("/admin/mobil/{$other->id}/foto/{$first->id}")->assertNotFound();
    }

    public function test_crud_kategori(): void
    {
        $this->actingAs($this->akun('admin'));

        $this->post('/admin/kategori', ['name' => 'Minibus'])->assertSessionHasNoErrors();
        $category = Category::where('slug', 'minibus')->firstOrFail();

        $this->put("/admin/kategori/{$category->id}", ['name' => 'Bus Kecil'])->assertSessionHasNoErrors();
        $this->assertSame('minibus', $category->refresh()->slug);

        $this->delete("/admin/kategori/{$category->id}");
        $this->assertModelMissing($category);

        $used = Category::where('slug', 'mpv')->firstOrFail();
        $this->delete("/admin/kategori/{$used->id}")->assertSessionHasErrors('category');
        $this->assertModelExists($used);
    }

    public function test_ubah_harga_dan_tarif_sopir(): void
    {
        $car = $this->mobil();

        $this->actingAs($this->akun('admin'))
            ->put('/admin/harga', ['prices' => [$car->id => 375000], 'driver_fee' => 175000])
            ->assertSessionHasNoErrors();

        $this->assertSame(375000, (int) $car->refresh()->price_per_day);
        $this->assertSame('175000', Setting::where('key', 'driver_fee_per_day')->value('value'));
        $this->get('/armada')->assertSee('Rp375.000');
    }
}
