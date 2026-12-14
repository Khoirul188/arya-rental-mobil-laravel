<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Fuel = 'fuel';
    case Service = 'service';
    case Repair = 'repair';
    case Tax = 'tax_insurance';
    case Driver = 'driver';
    case Operational = 'operational';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Fuel => 'BBM',
            self::Service => 'Servis rutin',
            self::Repair => 'Perbaikan',
            self::Tax => 'Pajak dan asuransi',
            self::Driver => 'Upah sopir',
            self::Operational => 'Operasional',
            self::Other => 'Lainnya',
        };
    }
}
