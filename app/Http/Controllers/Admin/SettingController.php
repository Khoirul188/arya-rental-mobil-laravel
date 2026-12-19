<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\RentalService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'whatsapp' => Setting::where('key', 'whatsapp')->value('value'),
            'banks' => PaymentService::bankAccounts(),
            'dpPercent' => PaymentService::dpPercent(),
            'dueHours' => PaymentService::dueHours(),
            'tolerance' => RentalService::toleranceMinutes(),
            'latePercent' => RentalService::latePercent(),
            'guarantee' => RentalService::guaranteeRequired(),
            'requirement' => RentalService::handoverRequirement(),
            'policy' => collect(\App\Support\RentalPolicy::DEFAULTS)->map(fn ($v, $k) => \App\Support\RentalPolicy::get($k))->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'bank_accounts' => ['required', 'string', 'max:500'],
            'dp_percent' => ['required', 'integer', 'between:1,100'],
            'payment_due_hours' => ['required', 'integer', 'between:1,168'],
            'handover_requirement' => ['required', 'in:full,dp'],
            'guarantee_required' => ['required', 'in:0,1'],
            'late_tolerance_minutes' => ['required', 'integer', 'between:0,1440'],
            'late_fee_percent' => ['required', 'integer', 'between:0,100'],
            'min_lead_minutes' => ['required', 'integer', 'between:0,1440'],
            'min_hours_self_drive' => ['required', 'integer', 'between:1,720'],
            'min_hours_with_driver' => ['required', 'integer', 'between:1,720'],
            'payment_grace_minutes' => ['required', 'integer', 'between:0,720'],
            'early_pickup_minutes' => ['required', 'integer', 'between:0,1440'],
            'buffer_minutes' => ['required', 'integer', 'between:0,720'],
        ], [
            'bank_accounts.required' => 'Isi rekening tujuan transfer.',
            'dp_percent.between' => 'DP antara 1 sampai 100 persen.',
            'payment_due_hours.between' => 'Batas bayar antara 1 sampai 168 jam.',
        ]);

        // Disimpan berawalan 62 agar tautan wa.me berfungsi.
        $data['whatsapp'] = filled($data['whatsapp']) ? Phone::international(Phone::normalize($data['whatsapp'])) : '';

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        return back()->with('status', 'Pengaturan disimpan.');
    }
}
