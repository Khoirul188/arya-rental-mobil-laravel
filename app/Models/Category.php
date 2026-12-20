<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function cars(): HasMany
    {
        return $this->hasMany(Car::class);
    }

    public function activityGroup(): string
    {
        return 'category';
    }

    public function activityName(): string
    {
        return 'kategori';
    }

    public function activityTitle(): string
    {
        return $this->name;
    }
}
