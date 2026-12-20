<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\ExpenseCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'car_id',
        'maintenance_id',
        'category',
        'description',
        'amount',
        'expense_date',
        'proof_file',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'category' => ExpenseCategory::class,
        ];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activityGroup(): string
    {
        return 'expense';
    }

    public function activityName(): string
    {
        return 'pengeluaran';
    }

    public function activityTitle(): string
    {
        return $this->description.' (Rp'.number_format((int) $this->amount, 0, ',', '.').')';
    }
}
