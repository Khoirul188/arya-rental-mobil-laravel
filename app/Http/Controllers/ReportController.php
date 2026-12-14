<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Laporan untuk Pemilik dan Admin. Hanya membaca. */
class ReportController extends Controller
{
    public function __invoke(Request $request, ReportService $reports, PaymentService $payments): View
    {
        $payments->expireOverdue();
        $period = Period::fromRequest($request);

        return view('reports.index', [
            'period' => $period,
            'totals' => $reports->totals($period),
            'monthly' => $reports->monthly($period),
            'categories' => $reports->expensesByCategory($period),
            'cars' => $reports->cars($period),
            'drivers' => $reports->drivers($period),
            'payments' => $reports->payments($period)->with('booking.customer')->latest('verified_at')->latest('id')
                ->paginate(10, ['*'], 'hal_bayar')->withQueryString(),
            'expenses' => Expense::with('car')->whereBetween('expense_date', $reports->dates($period))
                ->latest('expense_date')->latest('id')->paginate(10, ['*'], 'hal_biaya')->withQueryString(),
        ]);
    }
}
