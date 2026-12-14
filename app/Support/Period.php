<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Rentang tanggal laporan dari ?dari=...&sampai=... (bawaan: bulan ini). */
class Period
{
    public function __construct(public Carbon $from, public Carbon $to) {}

    public static function fromRequest(Request $request): self
    {
        $from = self::date($request->query('dari')) ?? now()->startOfMonth();
        $to = self::date($request->query('sampai')) ?? now()->endOfMonth();

        // Tanggal terbalik ditukar, bukan ditampilkan kosong.
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return new self($from->copy()->startOfDay(), $to->copy()->endOfDay());
    }

    private static function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return Carbon::parse($value);
    }

    /** @return array<string, array{dari:string, sampai:string}> */
    public static function presets(): array
    {
        $range = fn (Carbon $from, Carbon $to) => ['dari' => $from->format('Y-m-d'), 'sampai' => $to->format('Y-m-d')];
        $last = now()->startOfMonth()->subMonth();

        return [
            'Bulan ini' => $range(now()->startOfMonth(), now()->endOfMonth()),
            'Bulan lalu' => $range($last, $last->copy()->endOfMonth()),
            'Tahun ini' => $range(now()->startOfYear(), now()->endOfYear()),
        ];
    }

    public function label(): string
    {
        return $this->from->format('d/m/Y').' sampai '.$this->to->format('d/m/Y');
    }
}
