<x-layouts.panel title="Ubah Kategori">
  <div class="page">
    <header class="page-head">
      <div><h1>Ubah Kategori</h1><p><a class="link" href="{{ route('admin.categories.index') }}">&larr; Kembali</a></p></div>
    </header>

    <form class="panel form" method="POST" action="{{ route('admin.categories.update', $category) }}">
      @csrf @method('PUT')
      <label>Nama kategori<input name="name" value="{{ old('name', $category->name) }}" maxlength="255" required></label>
      <label>Deskripsi<input name="description" value="{{ old('description', $category->description) }}" maxlength="500"></label>
      <div class="full"><button class="btn">Simpan</button></div>
    </form>
  </div>
</x-layouts.panel>
