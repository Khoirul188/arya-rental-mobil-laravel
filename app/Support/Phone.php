<?php

namespace App\Support;

class Phone
{
    /** "+62 812-3456-7890" dan "081234567890" disimpan sama: 081234567890. */
    public static function normalize(?string $value): string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return str_starts_with($digits, '62') ? '0'.substr($digits, 2) : $digits;
    }

    /** Format untuk tautan wa.me. */
    public static function international(string $value): string
    {
        return preg_replace('/^0/', '62', self::normalize($value));
    }
}
