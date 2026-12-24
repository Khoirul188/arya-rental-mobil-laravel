<?php

namespace App\Support;

use App\Enums\RentalType;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\RentalService;

/**
 * Ketentuan Rental Mobil di landing page. Daftar Termasuk, Tidak termasuk, Lokasi, dan Dokumen
 * ditulis Admin (satu butir per baris). Aturan waktu dan pembayaran dibuat otomatis dari Pengaturan,
 * jadi angkanya tidak pernah berbeda dari yang benar-benar berlaku.
 */
class Terms
{
    public const GROUPS = ['included' => 'Termasuk', 'excluded' => 'Tidak termasuk', 'location' => 'Lokasi jemput dan kembali', 'documents' => 'Dokumen yang dibutuhkan'];

    public const TYPES = ['self_drive' => 'Lepas kunci', 'with_driver' => 'Dengan sopir'];

    /** Contoh awal. Sesuaikan dengan kebijakan usaha Anda di menu Ketentuan. */
    public const DEFAULTS = [
        'self_drive' => [
            'included' => "Mobil sesuai pilihan Anda\nDokumen kendaraan di dalam mobil\nPemeriksaan kondisi dan foto saat serah terima dan pengembalian\nBantuan lewat WhatsApp selama masa sewa",
            'excluded' => "Bahan bakar\nBiaya tol dan parkir\nDenda tilang selama masa sewa\nBiaya kerusakan akibat kelalaian penyewa\nSopir",
            'location' => "Ambil dan kembali di garasi kami\nLokasi lain bisa disepakati dengan Admin sebelum disetujui",
            'documents' => "Foto KTP yang jelas terbaca\nFoto SIM A yang masih berlaku\nNomor WhatsApp aktif",
        ],
        'with_driver' => [
            'included' => "Mobil beserta sopir\nJemput di lokasi penjemputan yang Anda isi\nBantuan lewat WhatsApp selama masa sewa",
            'excluded' => "Bahan bakar\nBiaya tol dan parkir\nMakan dan penginapan sopir untuk perjalanan menginap",
            'location' => "Penjemputan di alamat yang Anda isi saat memesan\nTujuan sesuai form pemesanan",
            'documents' => "Tidak perlu mengunggah KTP dan SIM\nNomor WhatsApp aktif",
        ],
    ];

    public static function key(string $type, string $group): string
    {
        return "terms_{$type}_{$group}";
    }

    /** Teks mentah untuk form Admin. Belum pernah disimpan berarti memakai contoh awal. */
    public static function raw(string $type, string $group): string
    {
        $row = Setting::where('key', self::key($type, $group))->first();

        return $row ? (string) $row->value : self::DEFAULTS[$type][$group];
    }

    /** @return array<int, string> butir-butir yang tampil di website (maksimal 12 per daftar) */
    public static function items(string $type, string $group): array
    {
        $lines = preg_split('/\R/', self::raw($type, $group)) ?: [];

        return array_slice(array_values(array_filter(array_map('trim', $lines), fn ($line) => $line !== '')), 0, 12);
    }

    /** @return array<string, array<string, array<int, string>>> */
    public static function forPublic(): array
    {
        $all = [];

        foreach (array_keys(self::TYPES) as $type) {
            foreach (array_keys(self::GROUPS) as $group) {
                $all[$type][$group] = self::items($type, $group);
            }
        }

        return $all;
    }

    /** @return array<int, string> */
    public static function rules(): array
    {
        $rules = [
            'Pemesanan paling cepat '.RentalPolicy::human(RentalPolicy::leadMinutes()).' sebelum jadwal mulai.',
            'Lama sewa minimal '.RentalPolicy::minHours(RentalType::SelfDrive).' jam untuk lepas kunci dan '.RentalPolicy::minHours(RentalType::WithDriver).' jam dengan sopir. Tarif dihitung per 24 jam, sisanya dibulatkan ke atas.',
            'Setelah disetujui, bayar DP minimal '.PaymentService::dpPercent().'% atau lunas dalam '.PaymentService::dueHours().' jam. Pemesanan yang belum dibayar sampai batas itu dibatalkan otomatis.',
            RentalService::handoverRequirement() === 'full'
                ? 'Mobil diserahkan setelah pembayaran lunas.'
                : 'Mobil diserahkan setelah DP terbayar, sisanya dilunasi sesuai kesepakatan.',
            'Terlambat mengembalikan lebih dari '.RentalService::toleranceMinutes().' menit dikenai denda '.RentalService::latePercent().'% dari tarif harian per jam.',
        ];

        $rules[] = 'Pelanggan yang tidak datang mengambil mobil setelah jadwal mulai tidak mendapat pengembalian DP.';

        if (RentalService::guaranteeRequired()) {
            $rules[] = 'Lepas kunci memerlukan jaminan saat serah terima (uang tunai, motor, atau kartu identitas) yang dikembalikan setelah mobil kembali dan tagihan lunas.';
        }

        return $rules;
    }
}
