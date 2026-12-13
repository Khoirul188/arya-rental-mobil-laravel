<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class PublicSeeder extends Seeder
{
    /** Melengkapi data contoh agar sama dengan prototype. Jalankan setelah MasterDataSeeder. */
    public function run(): void
    {
        $suv = Category::firstOrCreate(['slug' => 'suv'], ['name' => 'SUV']);

        // [nama, slug, merek, model, plat, tahun, kursi, bahan bakar, harga/hari]
        foreach ([
            ['Honda HR-V', 'honda-hr-v', 'Honda', 'HR-V', 'K 1005 XX', 2023, 5, 'bensin', 550000],
            ['Toyota Fortuner', 'toyota-fortuner', 'Toyota', 'Fortuner', 'K 1006 XX', 2023, 7, 'diesel', 1100000],
        ] as [$name, $slug, $brand, $model, $plate, $year, $seats, $fuel, $price]) {
            Car::firstOrCreate(['license_plate' => $plate], [
                'category_id' => $suv->id,
                'name' => $name,
                'slug' => $slug,
                'brand' => $brand,
                'model' => $model,
                'year' => $year,
                'transmission' => 'automatic',
                'fuel_type' => $fuel,
                'passenger_capacity' => $seats,
                'price_per_day' => $price,
                'features' => ['AC', 'Audio'],
                'status' => 'active',
            ]);
        }

        foreach ([
            'honda-brio-satya' => 'Lincah dan hemat bahan bakar untuk mobilitas dalam kota maupun perjalanan harian.',
            'toyota-avanza-g' => 'Kabin lega untuk 7 penumpang, cocok untuk perjalanan keluarga dan kegiatan luar kota.',
            'toyota-innova-reborn' => 'Suspensi nyaman dan kabin senyap untuk perjalanan jauh, dinas, maupun tamu penting.',
            'honda-hr-v' => 'Tampilan modern dengan posisi duduk tinggi dan fitur berkendara yang nyaman.',
            'toyota-fortuner' => 'SUV tangguh bertenaga diesel untuk perjalanan jarak jauh maupun medan beragam.',
            'mitsubishi-pajero-sport' => 'Kenyamanan kelas atas dengan tenaga responsif untuk perjalanan keluarga maupun bisnis.',
        ] as $slug => $description) {
            Car::where('slug', $slug)->whereNull('description')->update(['description' => $description]);
        }

        // Tarif sopir ini hanya contoh. Sesuaikan dengan tarif usaha Anda.
        Setting::firstOrCreate(['key' => 'driver_fee_per_day'], ['value' => '150000']);
    }
}
