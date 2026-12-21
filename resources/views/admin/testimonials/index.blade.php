<x-layouts.panel title="Testimoni">
  <div class="page">
    <x-panel.content-tabs />
    <header class="page-head">
      <div><h1>Testimoni</h1><p>Hanya testimoni yang ditayangkan yang tampil di landing page (maksimal 4 terbaru). Tulis testimoni asli dari pelanggan Anda.</p></div>
    </header>

    <form class="panel form" method="POST" enctype="multipart/form-data" action="{{ route('admin.testimonials.store') }}">
      @csrf
      @include('admin.testimonials.fields', ['testimonial' => null])
      <div class="full"><button class="btn">+ Tambah Testimoni</button></div>
    </form>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Pelanggan</th><th>Testimoni</th><th>Bintang</th><th>Status</th><th><span class="sr">Aksi</span></th></tr></thead>
          <tbody>
            @forelse ($testimonials as $testimonial)
              <tr>
                <td data-label="Pelanggan"><span class="with-thumb">@if ($testimonial->photo_path)<img class="round" src="{{ \App\Support\Media::url($testimonial->photo_path) }}" alt="" loading="lazy">@endif<b>{{ $testimonial->customer_name }}</b></span></td>
                <td data-label="Testimoni">{{ \Illuminate\Support\Str::limit($testimonial->content, 110) }}</td>
                <td data-label="Bintang">{{ $testimonial->rating }}/5</td>
                <td data-label="Status"><span class="status {{ $testimonial->is_published ? 'active' : '' }}"><i></i>{{ $testimonial->is_published ? 'Tayang' : 'Disembunyikan' }}</span></td>
                <td class="actions">
                  <form method="POST" action="{{ route('admin.testimonials.toggle', $testimonial) }}">
                    @csrf @method('PATCH')
                    <button class="btn small dark">{{ $testimonial->is_published ? 'Sembunyikan' : 'Tayangkan' }}</button>
                  </form>
                  <a class="btn small" href="{{ route('admin.testimonials.edit', $testimonial) }}">Ubah</a>
                  <form method="POST" action="{{ route('admin.testimonials.destroy', $testimonial) }}" data-confirm="Hapus testimoni dari {{ $testimonial->customer_name }}?">
                    @csrf @method('DELETE')
                    <button class="btn small ghost">Hapus</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="empty">Belum ada testimoni.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</x-layouts.panel>
