<?php

namespace App\Support;

use App\Models\Car;
use Illuminate\Support\Facades\Storage;

class CarPhoto
{
    /**
     * Urutan: foto unggahan Admin (tahap 5) -> public/images/armada/{slug}.webp -> placeholder.
     */
    public static function url(Car $car): string
    {
        $image = $car->images->sortByDesc('is_primary')->first();

        if ($image) {
            return Storage::disk('public')->url($image->image_path);
        }

        if (is_file(public_path("images/armada/{$car->slug}.webp"))) {
            return asset("images/armada/{$car->slug}.webp");
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="360" height="220" viewBox="0 0 360 220">'
            .'<g transform="translate(54 49) scale(.741)" fill="#c4c0bc">'
            .'<path d="M8 92Q6 66 42 62L76 56 118 20Q128 12 144 12H244Q270 12 282 34L304 66Q332 72 332 92V106H8Z"/>'
            .'<circle cx="78" cy="108" r="24" stroke="#fff" stroke-width="8"/>'
            .'<circle cx="262" cy="108" r="24" stroke="#fff" stroke-width="8"/></g>'
            .'<text x="180" y="207" text-anchor="middle" font-family="sans-serif" font-size="14" fill="#8d8985">Foto '
            .e($car->name).'</text></svg>';

        return 'data:image/svg+xml,'.rawurlencode($svg);
    }
}
