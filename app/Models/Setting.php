<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use LogsActivity;

    protected $fillable = [
        'key',
        'value',
    ];

    public function activityGroup(): string
    {
        return 'setting';
    }

    public function activityName(): string
    {
        return 'pengaturan';
    }

    public function activityTitle(): string
    {
        return $this->key;
    }
}
