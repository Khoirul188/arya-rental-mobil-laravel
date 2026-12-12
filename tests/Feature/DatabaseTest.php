<?php

namespace Tests\Feature;

use App\Models\Car;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_bisa_dijalankan_berulang(): void
    {
        $this->seed(MasterDataSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->assertDatabaseCount('cars', 4);
        $this->assertDatabaseCount('categories', 3);
    }

    public function test_relasi_mobil_dan_kategori(): void
    {
        $this->seed(MasterDataSeeder::class);

        $car = Car::where('license_plate', 'K 1002 XX')->firstOrFail();

        $this->assertSame('MPV', $car->category->name);
        $this->assertSame(['AC', 'Audio'], $car->features);
    }

    public function test_plat_nomor_harus_unik(): void
    {
        $this->seed(MasterDataSeeder::class);

        $this->expectException(QueryException::class);

        $copy = Car::firstOrFail()->replicate();
        $copy->slug = 'slug-lain';
        $copy->save();
    }
}
