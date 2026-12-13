<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Slug
{
    /** Membuat slug unik: nama, nama-2, nama-3, dan seterusnya. */
    public static function unique(Builder $query, string $name): string
    {
        $base = Str::slug($name) ?: 'data';
        $slug = $base;

        for ($i = 2; (clone $query)->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
