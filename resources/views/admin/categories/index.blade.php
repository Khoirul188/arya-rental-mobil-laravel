<x-layouts.panel title="Kategori">
  <div class="page">
    <header class="page-head">
      <div><h1>Kategori</h1><p>Dipakai untuk mengelompokkan dan menyaring mobil di website.</p></div>
    </header>

    <form class="panel form" method="POST" action="{{ route('admin.categories.store') }}">
      @csrf
      <label>Nama kategori<input name="name" value="{{ old('name') }}" maxlength="255" required placeholder="MPV"></label>
      <label>Deskripsi<input name="description" value="{{ old('description') }}" maxlength="500"></label>
      <div class="full"><button class="btn">+ Tambah Kategori</button></div>
    </form>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Nama</th><th>Deskripsi</th><th>Jumlah mobil</th><th><span class="sr">Aksi</span></th></tr></thead>
          <tbody>
            @forelse ($categories as $category)
              <tr>
                <td data-label="Nama"><b>{{ $category->name }}</b></td>
                <td data-label="Deskripsi">{{ $category->description ?: '-' }}</td>
                <td data-label="Jumlah mobil">{{ $category->cars_count }}</td>
                <td class="actions">
                  <a class="btn small" href="{{ route('admin.categories.edit', $category) }}">Ubah</a>
                  <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Hapus kategori {{ $category->name }}?">
                    @csrf @method('DELETE')
                    <button class="btn small ghost">Hapus</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="4" class="empty">Belum ada kategori.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</x-layouts.panel>
