<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Enums\RentalType;
use App\Models\Car;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('site.home', [
            'site' => self::site(),
            'cars' => $this->activeCars()->orderBy('price_per_day')->take(6)->get(),
            'faqs' => Faq::where('is_published', true)->orderBy('sort_order')->orderBy('id')->get(),
            'terms' => \App\Support\Terms::forPublic(),
            'termRules' => \App\Support\Terms::rules(),
            'promos' => Promo::current()->orderBy('ends_at')->take(3)->get(),
            'testimonials' => Testimonial::where('is_published', true)->latest()->take(4)->get(),
        ]);
    }

    public function fleet(Request $request): View
    {
        // Membebaskan jadwal yang batas bayarnya sudah lewat.
        app(\App\Services\PaymentService::class)->expireOverdue();

        [$query, $error] = $this->search($request);
        $category = $request->string('kategori')->toString() ?: null;

        $cars = $this->activeCars()
            ->when($category, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $category)))
            ->when(isset($query['mulai']), fn ($q) => $q->availableBetween(
                Carbon::parse($query['mulai']), Carbon::parse($query['selesai'])))
            ->orderBy('price_per_day')
            ->get();

        $summary = $cars->count().(isset($query['mulai']) ? ' armada tersedia' : ' armada');

        if (isset($query['layanan'])) {
            $summary .= ' · '.RentalType::from($query['layanan'])->label();
        }

        if (isset($query['mulai'])) {
            $summary .= ' · '.Carbon::parse($query['mulai'])->format('d/m/Y H:i')
                .' - '.Carbon::parse($query['selesai'])->format('d/m/Y H:i');
        }

        return view('site.fleet', [
            'site' => self::site(),
            'cars' => $cars,
            'categories' => Category::whereHas('cars', fn ($q) => $q->where('status', CarStatus::Active))->get(),
            'category' => $category,
            'query' => $query,
            'summary' => $summary,
            'searchError' => $error,
        ]);
    }

    public function show(Request $request, string $car): View
    {
        // Membebaskan jadwal yang batas bayarnya sudah lewat.
        app(\App\Services\PaymentService::class)->expireOverdue();

        [$query] = $this->search($request);
        $car = $this->activeCars()->where('slug', $car)->firstOrFail();

        return view('site.car', [
            'site' => self::site(),
            'car' => $car,
            'unavailable' => isset($query['mulai'])
                && ! $car->isAvailableBetween(Carbon::parse($query['mulai']), Carbon::parse($query['selesai'])),
            'cars' => $this->activeCars()->orderBy('price_per_day')->get(),
            'query' => $query,
            'driverFee' => (int) Setting::where('key', 'driver_fee_per_day')->value('value'),
        ]);
    }

    private function activeCars()
    {
        return Car::with(['category', 'images'])->where('status', CarStatus::Active);
    }

    /**
     * Memvalidasi parameter pencarian. Yang tidak valid tidak diteruskan ke halaman lain.
     *
     * @return array{0: array<string, string>, 1: ?string}
     */
    private function search(Request $request): array
    {
        $validator = Validator::make($request->query(), [
            'layanan' => ['nullable', Rule::enum(RentalType::class)],
            'mulai' => ['nullable', 'required_with:selesai', 'date_format:Y-m-d\TH:i',
                'after_or_equal:'.now()->addMinutes(\App\Support\RentalPolicy::leadMinutes())->format('Y-m-d\TH:i')],
            'selesai' => ['nullable', 'required_with:mulai', 'date_format:Y-m-d\TH:i', 'after:mulai'],
        ], [
            'mulai.after_or_equal' => 'Jadwal mulai paling cepat '.\App\Support\RentalPolicy::human(\App\Support\RentalPolicy::leadMinutes()).' dari sekarang.',
            'selesai.after' => 'Jadwal selesai harus lebih akhir dari jadwal mulai.',
            'required_with' => 'Lengkapi jadwal mulai dan selesai.',
            'date_format' => 'Format jadwal tidak valid.',
            'layanan' => 'Jenis layanan tidak dikenal.',
        ]);

        if ($validator->fails()) {
            return [[], $validator->errors()->first()];
        }

        return [array_filter($validator->validated()), null];
    }

    /** Data usaha dari tabel settings, dipakai di semua halaman publik. */
    public static function site(): array
    {
        $settings = Setting::pluck('value', 'key');
        $get = fn (string $key, string $default) => ($settings[$key] ?? '') ?: $default;

        return [
            'name' => $get('business_name', 'Arya Rental'),
            'phone' => $get('whatsapp', '08xx-xxxx-xxxx'),
            // wa.me hanya menerima angka: 08xx diubah menjadi 628xx.
            'whatsapp' => preg_replace(['/\D/', '/^0/'], ['', '62'], $settings['whatsapp'] ?? ''),
            'emergency' => $get('emergency_phone', '08xx-xxxx-xxxx'),
            'email' => $get('email', 'halo@aryarental.test'),
            'short_address' => $get('short_address', 'Panjang, Bae, Kudus'),
            'address' => $get('address', '6R9W+G87, Panjang, Kec. Bae, Kabupaten Kudus, Jawa Tengah 59326'),
            'map_embed_url' => $get('map_embed_url', 
                'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d1980.9512528145865!2d110.84543073556182!3d-6.781718681550921!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e70db24fa7c4bcb%3A0x648711ddbd7a5098!2s6R9W%2BG87%2C%20Panjang%2C%20Kec.%20Bae%2C%20Kabupaten%20Kudus%2C%20Jawa%20Tengah%2059326!5e0!3m2!1sid!2sid!4v1797141367148!5m2!1sid!2sid'),
            'owner_name' => $get('owner_name', 'Nabil Arya'),
            'owner_quote' => $get('owner_quote', 'Tempat kutipan dari pemilik usaha tentang komitmen pelayanan Arya Rental.'),
        ];
    }
}
