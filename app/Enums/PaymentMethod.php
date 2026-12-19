<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case BankTransfer = 'bank_transfer';
    case Cash = 'cash';
    /** Dibuat sistem saat uang jaminan tunai dipotong, tidak dipilih manual. */
    case Guarantee = 'guarantee';

    public function label(): string
    {
        return match ($this) {
            self::BankTransfer => 'Transfer bank',
            self::Cash => 'Tunai',
            self::Guarantee => 'Potong jaminan',
        };
    }
}
