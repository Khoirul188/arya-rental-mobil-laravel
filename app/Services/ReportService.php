<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Car;
use App\Models\DriverAssignment;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use App\Support\Period;
use Illuminate\Support\Collection;

/**
 * Semua angka laporan dihitung di sini.
 *
 * Pendapatan = pembayaran terverifikasi (menurut tanggal verifikasi) dikurangi refund.
 * Pengeluaran = catatan pengeluaran menurut tanggalnya.
 * Estimasi keuntungan = pendapatan - pengeluaran.
 */
class ReportService
{
    public function totals(Period $period): array
    {
        $payments = $this->payments($period)->get();
        $refunds = (int) $payments->where('payment_type', PaymentType::Refund)->sum('amount');
        $received = (int) $payments->sum('amount') - $refunds;
        $expense = (int) Expense::whereBetween('expense_date', $this->dates($period))->sum('amount');

        // Nilai kontrak: sewa yang mulai pada periode ini, sudah dibayar ataupun belum.
        $bookings = $this->bookings()->with('rentalReturn')->whereBetween('start_at', [$period->from, $period->to])->get();

        return [
            'received' => $received,
            'refunds' => $refunds,
            'income' => $received - $refunds,
            'expense' => $expense,
            'profit' => $received - $refunds - $expense,
            'bookings' => $bookings->count(),
            'contract' => (int) $bookings->sum(fn (Booking $b) => $b->total_price + ($b->rentalReturn?->total_additional_fee ?? 0)),
        ];
    }

    /** Pendapatan dan pengeluaran per bulan, berakhir di bulan akhir periode. */
    public function monthly(Period $period, int $months = 6): Collection
    {
        return collect(range($months - 1, 0))->map(function (int $back) use ($period) {
            $start = $period->to->copy()->startOfMonth()->subMonths($back);
            $totals = $this->totals(new Period($start, $start->copy()->endOfMonth()));

            return ['label' => $start->locale('id')->translatedFormat('M Y'), 'income' => $totals['income'], 'expense' => $totals['expense']];
        });
    }

    public function expensesByCategory(Period $period): Collection
    {
        return Expense::whereBetween('expense_date', $this->dates($period))->get()
            ->groupBy(fn (Expense $e) => $e->category->label())
            ->map(fn (Collection $items) => (int) $items->sum('amount'))
            ->sortDesc();
    }

    /** Performa armada (REP-01). Frekuensi dihitung dari mobil yang benar-benar diserahkan. */
    public function cars(Period $period): Collection
    {
        $rentals = Booking::whereIn('booking_status', [BookingStatus::Approved, BookingStatus::Completed])
            ->whereHas('handover', fn ($q) => $q->whereBetween('handover_date', [$period->from, $period->to]))
            ->get()->groupBy('car_id');

        $income = $this->payments($period)->with('booking')->get()
            ->groupBy('booking.car_id')
            ->map(fn (Collection $items) => (int) $items->sum(
                fn (Payment $p) => $p->payment_type === PaymentType::Refund ? -$p->amount : $p->amount));

        $expense = Expense::whereBetween('expense_date', $this->dates($period))->whereNotNull('car_id')->get()
            ->groupBy('car_id')->map(fn (Collection $items) => (int) $items->sum('amount'));

        // Mobil yang sudah dihapus tetap muncul jika punya angka pada periode ini.
        return Car::withTrashed()->orderBy('name')->get()
            ->filter(fn (Car $car) => ! $car->trashed() || $rentals->has($car->id) || $income->has($car->id) || $expense->has($car->id))
            ->map(fn (Car $car) => [
                'name' => $car->name,
                'plate' => $car->license_plate,
                'rentals' => $rentals->get($car->id)?->count() ?? 0,
                'days' => (int) ($rentals->get($car->id)?->sum('total_days') ?? 0),
                'income' => $income->get($car->id, 0),
                'expense' => $expense->get($car->id, 0),
            ])
            ->sortByDesc('income')->values();
    }

    /** Performa sopir (REP-02), menurut tanggal mulai sewa. */
    public function drivers(Period $period): Collection
    {
        $tasks = DriverAssignment::whereHas('booking', fn ($q) => $q->whereBetween('start_at', [$period->from, $period->to]))
            ->get()->groupBy('driver_id');

        return User::where(fn ($q) => $q->whereIn('id', $tasks->keys())
            ->orWhereHas('roles', fn ($r) => $r->where('name', Role::Driver->value)))
            ->orderBy('name')->get()
            ->map(function (User $driver) use ($tasks) {
                $mine = $tasks->get($driver->id) ?? collect();

                return [
                    'name' => $driver->name,
                    'total' => $mine->count(),
                    'completed' => $mine->where('task_status', AssignmentStatus::Completed)->count(),
                    'active' => $mine->whereIn('task_status', DriverService::ACTIVE)->count(),
                    'rejected' => $mine->where('task_status', AssignmentStatus::Rejected)->count(),
                    'cancelled' => $mine->where('task_status', AssignmentStatus::Cancelled)->count(),
                ];
            });
    }

    /** Seluruh data laporan untuk ekspor PDF dan Excel (tanpa pagination). */
    public function bundle(Period $period): array
    {
        return [
            'period' => $period,
            'totals' => $this->totals($period),
            'categories' => $this->expensesByCategory($period),
            'cars' => $this->cars($period),
            'drivers' => $this->drivers($period),
            'payments' => $this->payments($period)->with('booking.customer')->orderBy('verified_at')->orderBy('id')->get(),
            'expenses' => Expense::with('car')->whereBetween('expense_date', $this->dates($period))->orderBy('expense_date')->orderBy('id')->get(),
        ];
    }

    /** Kondisi saat ini, tidak tergantung periode. */
    public function now(): array
    {
        $out = Booking::where('booking_status', BookingStatus::Approved)->whereHas('handover')->whereDoesntHave('rentalReturn');
        $remaining = $this->bookings()->where('booking_status', BookingStatus::Approved)->with(['payments', 'rentalReturn'])->get()
            ->map(fn (Booking $b) => PaymentService::summary($b, true)['remaining'])->filter();

        return [
            'cars' => Car::count(),
            'rented' => (clone $out)->count(),
            'late' => (clone $out)->where('end_at', '<', now())->count(),
            'maintenance' => Car::where('status', CarStatus::Maintenance)->count(),
            'pending' => Booking::where('booking_status', BookingStatus::Pending)->count(),
            'upcoming' => Booking::where('booking_status', BookingStatus::Approved)->whereDoesntHave('handover')->count(),
            'unpaidCount' => $remaining->count(),
            'unpaid' => (int) $remaining->sum(),
        ];
    }

    public function payments(Period $period)
    {
        return Payment::where('payment_status', PaymentStatus::Verified)->whereBetween('verified_at', [$period->from, $period->to]);
    }

    public function dates(Period $period): array
    {
        return [$period->from->format('Y-m-d'), $period->to->format('Y-m-d 23:59:59')];
    }

    private function bookings()
    {
        return Booking::whereIn('booking_status', [BookingStatus::Approved, BookingStatus::Completed]);
    }
}
