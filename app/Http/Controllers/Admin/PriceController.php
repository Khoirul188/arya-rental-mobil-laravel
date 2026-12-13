<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PriceController extends Controller
{
    public function edit(): View
    {
        return view('admin.prices', [
            'cars' => Car::with('category')->orderBy('name')->get(),
            'driverFee' => (int) Setting::where('key', 'driver_fee_per_day')->value('value'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'prices' => ['required', 'array'],
            'prices.*' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'driver_fee' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ], [], ['prices.*' => 'harga', 'driver_fee' => 'tarif sopir']);

        DB::transaction(function () use ($data) {
            foreach (Car::findMany(array_keys($data['prices'])) as $car) {
                $car->update(['price_per_day' => $data['prices'][$car->id]]);
            }

            Setting::updateOrCreate(['key' => 'driver_fee_per_day'], ['value' => (string) $data['driver_fee']]);
        });

        return back()->with('status', 'Harga disimpan.');
    }
}
