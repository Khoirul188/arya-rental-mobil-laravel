<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use App\Services\ReportService;
use App\Support\Period;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reports, PaymentService $payments): View
    {
        $payments->expireOverdue();
        $month = new Period(now()->startOfMonth(), now()->endOfMonth());

        return view('owner.dashboard', [
            'now' => $reports->now(),
            'totals' => $reports->totals($month),
            'monthly' => $reports->monthly($month),
        ]);
    }
}
