<x-layouts.panel title="Promo">
  <div class="page">
    <x-panel.content-tabs />
    <header class="page-head">
      <div><h1>Promo</h1><p>Tampil di landing page. Pelanggan bisa memasukkan kodenya saat memesan; potongan hanya berlaku untuk tarif mobil.</p></div>
    </header>

    <form class="panel form" method="POST" enctype="multipart/form-data" action="{{ route('admin.promos.store') }}">
      @csrf
      @include('admin.promos.fields', ['promo' => null])
      <div class="full"><button class="btn">+ Tambah Promo</button></div>
    </form>

    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Kode</th><th>Promo</th><th>Potongan</th><th>Periode</th><th>Status</th><th><span class="sr">Aksi</span></th></tr></thead>
          <tbody>
            @forelse ($promos as $promo)
              @php $live = $promo->is_active && $promo->starts_at->lte(today()) && $promo->ends_at->gte(today()); @endphp
              <tr>
                <td data-label="Kode"><span class="plate">{{ $promo->code }}</span></td>
                <td data-label="Promo"><span class="with-thumb">@if ($promo->image_path)<img src="{{ \App\Support\Media::url($promo->image_path) }}" alt="" loading="lazy">@endif<span><b>{{ $promo->title }}</b>@if ($promo->description)<br><small class="muted">{{ $promo->description }}</small>@endif</span></span></td>
                <td data-label="Potongan">{{ $promo->discountLabel() }}</td>
                <td data-label="Periode">{{ $promo->starts_at->format('d/m/Y') }} - {{ $promo->ends_at->format('d/m/Y') }}</td>
                <td data-label="Status"><span class="status {{ $live ? 'active' : '' }}"><i></i>{{ ! $promo->is_active ? 'Nonaktif' : ($live ? 'Berlaku' : ($promo->starts_at->gt(today()) ? 'Belum mulai' : 'Berakhir')) }}</span></td>
                <td class="actions">
                  <a class="btn small" href="{{ route('admin.promos.edit', $promo) }}">Ubah</a>
                  <form method="POST" action="{{ route('admin.promos.destroy', $promo) }}" data-confirm="Hapus promo {{ $promo->code }}? Pemesanan lama tetap menyimpan potongannya.">
                    @csrf @method('DELETE')
                    <button class="btn small ghost">Hapus</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="empty">Belum ada promo.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</x-layouts.panel>
