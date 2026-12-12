<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Driver = 'driver';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Staff => 'Staf',
            self::Driver => 'Sopir',
            self::Owner => 'Pemilik',
        };
    }

    public function dashboardRoute(): string
    {
        return $this->value.'.dashboard';
    }
}
