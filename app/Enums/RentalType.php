<?php

namespace App\Enums;

enum RentalType: string
{
    case SelfDrive = 'self_drive';
    case WithDriver = 'with_driver';

    public function label(): string
    {
        return match ($this) {
            self::SelfDrive => 'Lepas kunci',
            self::WithDriver => 'Dengan sopir',
        };
    }
}
