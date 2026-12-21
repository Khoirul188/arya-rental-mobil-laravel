<x-layouts.panel title="Ubah Promo">
  <div class="page">
    <x-panel.content-tabs />
    <header class="page-head">
      <div><h1>Ubah Promo</h1><p><a class="link" href="{{ route('admin.promos.index') }}">&larr; Kembali</a></p></div>
    </header>

    <form class="panel form" method="POST" enctype="multipart/form-data" action="{{ route('admin.promos.update', $promo) }}">
      @csrf @method('PUT')
      @include('admin.promos.fields')
      <p class="full muted">Perubahan tidak mengubah pemesanan yang sudah memakai promo ini.</p>
      <div class="full"><button class="btn">Simpan</button></div>
    </form>
  </div>
</x-layouts.panel>
