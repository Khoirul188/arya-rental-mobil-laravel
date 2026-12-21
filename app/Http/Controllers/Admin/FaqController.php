<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** FAQ di landing page (PUB-12). Urutan tampil mengikuti kolom urutan, lalu yang lebih dulu dibuat. */
class FaqController extends Controller
{
    public function index(): View
    {
        return view('admin.faqs.index', ['faqs' => Faq::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort_order'] ??= (int) Faq::max('sort_order') + 1;
        Faq::create($data);

        return back()->with('status', 'FAQ ditambahkan.');
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faqs.edit', ['faq' => $faq]);
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort_order'] ??= $faq->sort_order;
        $faq->update($data);

        return redirect()->route('admin.faqs.index')->with('status', 'FAQ diperbarui.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('status', 'FAQ dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'between:0,9999'],
            'is_published' => ['nullable', 'boolean'],
        ], [], ['question' => 'pertanyaan', 'answer' => 'jawaban', 'sort_order' => 'urutan']);

        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
