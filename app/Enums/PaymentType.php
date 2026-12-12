<?php

namespace App\Enums;

enum PaymentType: string
{
    case DownPayment = 'down_payment';
    case Remaining = 'remaining';
    case FullPayment = 'full_payment';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::DownPayment => 'DP',
            self::Remaining => 'Pelunasan',
            self::FullPayment => 'Bayar penuh',
            self::Refund => 'Pengembalian dana',
        };
    }
}
