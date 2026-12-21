<x-layouts.panel title="FAQ">
  <div class="page">
    <x-panel.content-tabs />
    <header class="page-head">
      <div><h1>FAQ</h1><p>Pertanyaan yang sering diajukan, tampil di landing page. Contoh awal bisa Anda ubah atau hapus.</p></div>
    </header>

    <form class="panel form" method="POST" action="{{ route('admin.faqs.store') }}">
      @csrf
      @include('admin.faqs.fields', ['faq' => null])
      <div class="full"><button class="btn">+ Tambah FAQ</button></div>
    </form>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Urutan</th><th>Pertanyaan</th><th>Status</th><th><span class="sr">Aksi</span></th></tr></thead>
          <tbody>
            @forelse ($faqs as $faq)
              <tr>
                <td data-label="Urutan">{{ $faq->sort_order }}</td>
                <td data-label="Pertanyaan"><span><b>{{ $faq->question }}</b><br><small class="muted">{{ \Illuminate\Support\Str::limit($faq->answer, 110) }}</small></span></td>
                <td data-label="Status"><span class="status {{ $faq->is_published ? 'active' : '' }}"><i></i>{{ $faq->is_published ? 'Tayang' : 'Disembunyikan' }}</span></td>
                <td class="actions">
                  <a class="btn small" href="{{ route('admin.faqs.edit', $faq) }}">Ubah</a>
                  <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" data-confirm="Hapus FAQ ini?">
                    @csrf @method('DELETE')
                    <button class="btn small ghost">Hapus</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="4" class="empty">Belum ada FAQ.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</x-layouts.panel>
