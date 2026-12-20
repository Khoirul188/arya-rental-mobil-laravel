<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExpenseCategory;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarMaintenance;
use App\Services\MaintenanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    public function __construct(private MaintenanceService $maintenance) {}

    public function store(Request $request, Car $car): RedirectResponse
    {
        $data = $request->validate([
            'maintenance_type' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'start_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'end_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'status' => ['required', Rule::in(['scheduled', 'in_progress'])],
        ], [
            'required' => ':attribute wajib diisi.',
            'date_format' => 'Format :attribute tidak valid.',
        ], ['maintenance_type' => 'Jenis perawatan', 'start_at' => 'Waktu mulai', 'end_at' => 'Waktu selesai', 'status' => 'Status']);

        $this->maintenance->schedule($car, $request->user(), $data);

        return back()->with('status', 'Perawatan dicatat. Mobil tidak bisa dipesan pada rentang waktu itu.');
    }

    public function finish(Request $request, Car $car, CarMaintenance $maintenance): RedirectResponse
    {
        $data = $request->validate([
            'end_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'cost' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'category' => ['required', Rule::in([ExpenseCategory::Service->value, ExpenseCategory::Repair->value])],
        ], [
            'required' => ':attribute wajib diisi.',
            'cost.integer' => 'Biaya ditulis angka saja, tanpa titik. Isi 0 jika tanpa biaya.',
        ], ['end_at' => 'Waktu selesai', 'cost' => 'Biaya', 'category' => 'Kategori biaya']);

        $this->maintenance->finish($maintenance, $request->user(), Carbon::createFromFormat('Y-m-d\TH:i', $data['end_at']), (int) $data['cost'], ExpenseCategory::from($data['category']));

        return back()->with('status', 'Perawatan selesai.'.((int) $data['cost'] > 0 ? ' Biayanya otomatis tercatat di Pengeluaran.' : ''));
    }

    public function cancel(Car $car, CarMaintenance $maintenance): RedirectResponse
    {
        $this->maintenance->cancel($maintenance);

        return back()->with('status', 'Perawatan dibatalkan.');
    }
}
