<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Gambar promo dan foto testimoni. Tampil publik, jadi disimpan di disk public (bukan privat). */
class Media
{
    /** @return array<int, string> */
    public static function rule(): array
    {
        return ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
    }

    public static function messages(string $field): array
    {
        return [
            "{$field}.mimes" => 'Gambar harus JPG, PNG, atau WebP.',
            "{$field}.max" => 'Ukuran gambar maksimal 2 MB.',
            "{$field}.uploaded" => 'Gambar gagal diunggah. Ukurannya mungkin terlalu besar.',
        ];
    }

    /** Nama file dibuat acak oleh Laravel, bukan dari nama asli. */
    public static function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'public') ?: throw new \RuntimeException('Gambar gagal disimpan.');
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? asset('storage/'.$path) : null;
    }
}
