<x-layouts.panel title="Ketentuan Rental">
  <div class="page">
    <x-panel.content-tabs />
    <header class="page-head">
      <div><h1>Ketentuan Rental Mobil</h1><p>Tampil di landing page. Tulis satu butir per baris. Daftar yang dikosongkan tidak ditampilkan.</p></div>
    </header>

    <form class="panel form" method="POST" action="{{ route('admin.terms.update') }}">
      @csrf @method('PUT')
      @foreach (\App\Support\Terms::TYPES as $type => $typeLabel)
        <h2 class="full">Syarat sewa {{ strtolower($typeLabel) }}</h2>
        @foreach (\App\Support\Terms::GROUPS as $group => $groupLabel)
          <label>{{ $groupLabel }}
            <textarea name="{{ \App\Support\Terms::key($type, $group) }}" rows="5" maxlength="1000">{{ old(\App\Support\Terms::key($type, $group), \App\Support\Terms::raw($type, $group)) }}</textarea></label>
        @endforeach
      @endforeach
      <div class="full"><button class="btn">Simpan</button></div>
    </form>

    <div class="panel">
      <div class="panel-head"><h2>Aturan waktu dan pembayaran (otomatis)</h2></div>
      <p class="muted">Daftar ini dibuat dari menu Pengaturan, jadi angkanya selalu sama dengan yang berlaku. Ubah angkanya di <a class="link" href="{{ route('admin.settings.edit') }}">Pengaturan</a>.</p>
      <ul class="plain-list">
        @foreach ($rules as $rule)<li>{{ $rule }}</li>@endforeach
      </ul>
    </div>
  </div>
</x-layouts.panel>
