<?php

namespace App\Support;

use App\Models\Car;
use App\Models\CarImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CarGallery
{
    public const MAX_PHOTOS = 8;

    /** Aturan validasi unggahan, dipakai saat tambah mobil dan tambah foto. */
    public static function rules(): array
    {
        return [
            'photos' => ['array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public static function messages(): array
    {
        return [
            'photos.max' => 'Maksimal '.self::MAX_PHOTOS.' foto.',
            'photos.*.image' => 'File harus berupa gambar.',
            'photos.*.mimes' => 'Foto harus JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran tiap foto maksimal 2 MB.',
            'photos.*.uploaded' => 'Foto gagal diunggah. Ukurannya mungkin terlalu besar.',
        ];
    }

    /** @param array<int, UploadedFile> $files */
    public static function add(Car $car, array $files): void
    {
        $hasPrimary = $car->images()->where('is_primary', true)->exists();
        $order = (int) $car->images()->max('sort_order');

        foreach ($files as $file) {
            $car->images()->create([
                // Nama file dibuat acak oleh Laravel, bukan dari nama asli.
                'image_path' => $file->store('cars', 'public'),
                'is_primary' => ! $hasPrimary,
                'sort_order' => ++$order,
            ]);
            $hasPrimary = true;
        }
    }

    public static function setPrimary(CarImage $image): void
    {
        DB::transaction(function () use ($image) {
            CarImage::where('car_id', $image->car_id)->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    public static function delete(CarImage $image): void
    {
        DB::transaction(function () use ($image) {
            $image->delete();

            // Jika foto utama dihapus, foto berikutnya menjadi utama.
            if ($image->is_primary) {
                CarImage::where('car_id', $image->car_id)->orderBy('sort_order')->first()
                    ?->update(['is_primary' => true]);
            }
        });

        Storage::disk('public')->delete($image->image_path);
    }
}
