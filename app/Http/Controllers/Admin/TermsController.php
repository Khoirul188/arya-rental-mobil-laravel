<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Terms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Ketentuan Rental Mobil di landing page. Satu butir per baris. */
class TermsController extends Controller
{
    public function edit(): View
    {
        return view('admin.terms.edit', ['rules' => Terms::rules()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (array_keys(Terms::TYPES) as $type) {
            foreach (array_keys(Terms::GROUPS) as $group) {
                $rules[Terms::key($type, $group)] = ['nullable', 'string', 'max:1000'];
            }
        }

        $data = $request->validate($rules, ['*.max' => 'Setiap daftar maksimal 1000 karakter.']);

        foreach ($rules as $key => $unused) {
            // Kosong disimpan sebagai kosong: daftar itu tidak tampil. Belum pernah disimpan berarti memakai contoh awal.
            Setting::updateOrCreate(['key' => $key], ['value' => trim((string) ($data[$key] ?? ''))]);
        }

        return back()->with('status', 'Ketentuan disimpan.');
    }
}
