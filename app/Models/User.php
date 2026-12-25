<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'photo',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function driverProfile(): HasOne
    {
        return $this->hasOne(DriverProfile::class);
    }

    public function driverAssignments(): HasMany
    {
        return $this->hasMany(DriverAssignment::class, 'driver_id');
    }

    public function activityGroup(): string
    {
        return 'user';
    }

    public function activityName(): string
    {
        return 'pengguna';
    }

    public function activityTitle(): string
    {
        return $this->name.' ('.$this->email.')';
    }

    /** Akun nonaktif tidak dikirimi tautan reset (dan reset-nya juga ditolak di ResetUserPassword). */
    public function sendPasswordResetNotification($token): void
    {
        if ($this->is_active) {
            // Email selalu berbahasa Indonesia (teks bawaan framework diterjemahkan lewat lang/id.json).
            $this->notify((new \Illuminate\Auth\Notifications\ResetPassword($token))->locale('id'));
        }
    }
}
