<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use LogsActivity;

    protected $fillable = [
        'question',
        'answer',
        'sort_order',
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
        return 'faq';
    }

    public function activityName(): string
    {
        return 'FAQ';
    }

    public function activityTitle(): string
    {
        return \Illuminate\Support\Str::limit($this->question, 60);
    }
}
