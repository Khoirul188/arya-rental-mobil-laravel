<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    /**
     * Data contoh. updateOrCreate membuat seeder aman dijalankan berulang.
     */
    public function run(): void
    {
        $categories = [];

        foreach (['City Car', 'MPV', 'SUV'] as $name) {
            $categories[$name] = Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }

        // [kategori, nama, merek, model, plat, tahun, transmisi, kursi, harga/hari]
        $cars = [
            ['City Car', 'Honda Brio Satya', 'Honda', 'Brio', 'K 1001 XX', 2023, 'manual', 5, 300000],
            ['MPV', 'Toyota Avanza G', 'Toyota', 'Avanza', 'K 1002 XX', 2024, 'manual', 7, 350000],
            ['MPV', 'Toyota Innova Reborn', 'Toyota', 'Innova', 'K 1003 XX', 2022, 'automatic', 7, 600000],
            ['SUV', 'Mitsubishi Pajero Sport', 'Mitsubishi', 'Pajero Sport', 'K 1004 XX', 2023, 'automatic', 7, 1200000],
        ];

        foreach ($cars as [$category, $name, $brand, $model, $plate, $year, $transmission, $seats, $price]) {
            Car::updateOrCreate(
                ['license_plate' => $plate],
                [
                    'category_id' => $categories[$category]->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'brand' => $brand,
                    'model' => $model,
                    'year' => $year,
                    'transmission' => $transmission,
                    'fuel_type' => $category === 'SUV' ? 'diesel' : 'bensin',
                    'passenger_capacity' => $seats,
                    'price_per_day' => $price,
                    'features' => ['AC', 'Audio'],
                    'status' => 'active',
                ],
            );
        }

        foreach ([
            'business_name' => 'Arya Rental',
            'whatsapp' => '',
            'address' => '',
            'payment_due_hours' => '24',
            'dp_percent' => '30',
            'bank_accounts' => '',
            'handover_requirement' => 'full',
            'late_tolerance_minutes' => '60',
            'late_fee_percent' => '10',
        ] as $key => $value) {
            // firstOrCreate: tidak menimpa pengaturan yang sudah diubah Admin.
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        Faq::updateOrCreate(
            ['question' => 'Apakah harus membuat akun untuk memesan?'],
            ['answer' => 'Tidak. Cukup isi formulir pemesanan.', 'sort_order' => 1],
        );
    }
}
