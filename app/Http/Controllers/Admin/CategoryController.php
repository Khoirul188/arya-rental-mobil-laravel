<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('cars')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Slug::unique(Category::query(), $data['name']);
        Category::create($data);

        return back()->with('status', 'Kategori ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', ['category' => $category]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        // Slug tidak diubah agar alamat filter di website publik tetap sama.
        $category->update($this->validated($request, $category));

        return redirect()->route('admin.categories.index')->with('status', 'Kategori diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Termasuk mobil yang sudah dihapus, karena datanya masih menunjuk kategori ini.
        if ($category->cars()->withTrashed()->exists()) {
            return back()->withErrors(['category' => "Kategori {$category->name} masih dipakai mobil, jadi tidak bisa dihapus."]);
        }

        $category->delete();

        return back()->with('status', 'Kategori dihapus.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.unique' => 'Nama kategori sudah ada.',
        ], ['name' => 'nama kategori']);
    }
}
