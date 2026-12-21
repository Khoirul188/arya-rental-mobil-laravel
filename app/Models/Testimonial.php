<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use LogsActivity;

    protected $fillable = [
        'customer_name',
        'content',
        'photo_path',
        'rating',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function activityGroup(): string
    {
        return 'testimonial';
    }

    public function activityName(): string
    {
        return 'testimoni';
    }

    public function activityTitle(): string
    {
        return $this->customer_name;
    }
}
