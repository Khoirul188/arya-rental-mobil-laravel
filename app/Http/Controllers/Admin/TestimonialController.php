<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Testimoni yang tampil di landing page (WEB-02). Hanya yang berstatus tayang yang terlihat publik. */
class TestimonialController extends Controller
{
    public function index(): View
    {
        return view('admin.testimonials.index', [
            'testimonials' => Testimonial::latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['photo_path'] = $request->hasFile('photo') ? Media::store($request->file('photo'), 'testimonials') : null;
        Testimonial::create($data);

        return back()->with('status', 'Testimoni ditambahkan.');
    }

    public function edit(Testimonial $testimonial): View
    {
        return view('admin.testimonials.edit', ['testimonial' => $testimonial]);
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $this->validated($request);
        $old = $testimonial->photo_path;

        if ($request->hasFile('photo')) {
            $data['photo_path'] = Media::store($request->file('photo'), 'testimonials');
        } elseif ($request->boolean('remove_photo')) {
            $data['photo_path'] = null;
        }

        $testimonial->update($data);

        if ($old && $old !== $testimonial->photo_path) {
            Media::delete($old);
        }

        return redirect()->route('admin.testimonials.index')->with('status', 'Testimoni diperbarui.');
    }

    public function toggle(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['is_published' => ! $testimonial->is_published]);

        return back()->with('status', $testimonial->is_published ? 'Testimoni ditayangkan.' : 'Testimoni disembunyikan.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();
        Media::delete($testimonial->photo_path);

        return back()->with('status', 'Testimoni dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'content' => ['required', 'string', 'max:400'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'is_published' => ['nullable', 'boolean'],
            'photo' => Media::rule(),
        ], Media::messages('photo'), ['customer_name' => 'nama pelanggan', 'content' => 'isi testimoni', 'rating' => 'bintang', 'photo' => 'foto']);

        $data['is_published'] = $request->boolean('is_published');
        unset($data['photo']);

        return $data;
    }
}
