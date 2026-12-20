<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Promo (WEB-01). Kode promo bisa dimasukkan pelanggan saat memesan. */
class PromoController extends Controller
{
    public function index(): View
    {
        return view('admin.promos.index', [
            'promos' => Promo::orderByDesc('is_active')->orderByDesc('ends_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Promo::create($this->validated($request));

        return back()->with('status', 'Promo ditambahkan.');
    }

    public function edit(Promo $promo): View
    {
        return view('admin.promos.edit', ['promo' => $promo]);
    }

    public function update(Request $request, Promo $promo): RedirectResponse
    {
        $promo->update($this->validated($request, $promo));

        return redirect()->route('admin.promos.index')->with('status', 'Promo diperbarui.');
    }

    /** Pemesanan lama tetap menyimpan kode dan potongannya sendiri. */
    public function destroy(Promo $promo): RedirectResponse
    {
        $promo->delete();

        return back()->with('status', 'Promo dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Promo $promo = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9-]+$/', Rule::unique('promos', 'code')->ignore($promo)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'discount_type' => ['required', Rule::in(array_keys(Promo::TYPES))],
            'discount_value' => ['required', 'integer', 'min:1', 'max:100000000',
                Rule::when($request->input('discount_type') === 'percent', ['max:100'])],
            'starts_at' => ['required', 'date_format:Y-m-d'],
            'ends_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.regex' => 'Kode hanya boleh huruf besar, angka, dan tanda hubung.',
            'code.unique' => 'Kode promo sudah dipakai.',
            'discount_value.max' => 'Diskon persen maksimal 100.',
            'ends_at.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ], [
            'code' => 'kode', 'title' => 'judul', 'discount_type' => 'jenis diskon', 'discount_value' => 'nilai diskon',
            'starts_at' => 'tanggal mulai', 'ends_at' => 'tanggal selesai',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
