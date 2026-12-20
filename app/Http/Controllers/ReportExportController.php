<?php

namespace App\Http\Controllers;

use App\Enums\PaymentType;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Support\Pdf;
use App\Support\Period;
use App\Support\Xlsx;
use Illuminate\Http\Request;

/** Unduh laporan (PDF atau Excel) untuk periode yang dipilih. Hanya membaca. */
class ReportExportController extends Controller
{
    public function pdf(Request $request, ReportService $reports, PaymentService $payments)
    {
        $payments->expireOverdue();
        $period = Period::fromRequest($request);

        return Pdf::download('pdf.report', $reports->bundle($period) + ['site' => PublicController::site()], $this->name($period, 'pdf'));
    }

    public function excel(Request $request, ReportService $reports, PaymentService $payments)
    {
        $payments->expireOverdue();
        $period = Period::fromRequest($request);
        $data = $reports->bundle($period);
        $t = $data['totals'];

        return Xlsx::download($this->name($period, 'xlsx'), [
            'Ringkasan' => [
                ['Laporan', $period->label()],
                ['Pendapatan', $t['income']],
                ['Refund (sudah dikurangi)', $t['refunds']],
                ['Pengeluaran', $t['expense']],
                ['Estimasi keuntungan', $t['profit']],
                ['Nilai kontrak', $t['contract']],
                ['Jumlah sewa mulai pada periode', $t['bookings']],
            ],
            'Pembayaran' => array_merge([['Tanggal verifikasi', 'Kode', 'Booking', 'Pelanggan', 'Jenis', 'Metode', 'Jumlah']],
                $data['payments']->map(fn ($p) => [
                    $p->verified_at?->format('Y-m-d H:i'), $p->payment_code, $p->booking->booking_code, $p->booking->customer->name,
                    $p->payment_type->label(), $p->payment_method->label(),
                    (int) ($p->payment_type === PaymentType::Refund ? -$p->amount : $p->amount),
                ])->all()),
            'Pengeluaran' => array_merge([['Tanggal', 'Kategori', 'Mobil', 'Keterangan', 'Jumlah']],
                $data['expenses']->map(fn ($e) => [$e->expense_date->format('Y-m-d'), $e->category->label(), $e->car?->name ?? 'Umum', $e->description, (int) $e->amount])->all()),
            'Per kategori' => array_merge([['Kategori', 'Jumlah']],
                collect($data['categories'])->map(fn ($amount, $label) => [$label, (int) $amount])->values()->all()),
            'Mobil' => array_merge([['Mobil', 'Plat', 'Disewa (kali)', 'Hari sewa', 'Pendapatan', 'Biaya mobil', 'Selisih']],
                $data['cars']->map(fn ($c) => [$c['name'], $c['plate'], $c['rentals'], $c['days'], $c['income'], $c['expense'], $c['income'] - $c['expense']])->all()),
            'Sopir' => array_merge([['Sopir', 'Penugasan', 'Selesai', 'Berjalan', 'Ditolak', 'Dibatalkan']],
                $data['drivers']->map(fn ($d) => [$d['name'], $d['total'], $d['completed'], $d['active'], $d['rejected'], $d['cancelled']])->all()),
        ]);
    }

    private function name(Period $period, string $ext): string
    {
        return 'laporan-'.$period->from->format('Ymd').'-'.$period->to->format('Ymd').'.'.$ext;
    }
}
