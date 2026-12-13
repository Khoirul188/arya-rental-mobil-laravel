<x-layouts.panel title="Mobil">
  <div class="page">
    <header class="page-head">
      <div><h1>{{ $trashed ? 'Mobil Terhapus' : 'Mobil' }}</h1><p>Kelola data, status, dan foto kendaraan.</p></div>
      <a class="btn" href="{{ route('admin.cars.create') }}">+ Tambah Mobil</a>
    </header>

    <div class="panel">
      <form class="filters" method="GET" action="{{ route('admin.cars.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama atau plat" aria-label="Cari">
        <select name="kategori" aria-label="Kategori">
          <option value="">Semua kategori</option>
          @foreach ($categories as $item)
            <option value="{{ $item->id }}" @selected($category === $item->id)>{{ $item->name }}</option>
          @endforeach
        </select>
        <select name="status" aria-label="Status">
          <option value="">Semua status</option>
          @foreach (\App\Enums\CarStatus::cases() as $item)
            <option value="{{ $item->value }}" @selected($status === $item)>{{ $item->label() }}</option>
          @endforeach
        </select>
        @if ($trashed)<input type="hidden" name="terhapus" value="1">@endif
        <button class="btn small">Filter</button>
        @if ($trashed)
          <a class="link" href="{{ route('admin.cars.index') }}">Kembali ke daftar mobil</a>
        @else
          <a class="link" href="{{ route('admin.cars.index', ['terhapus' => 1]) }}">Lihat yang terhapus</a>
        @endif
      </form>
      <x-panel.car-table :cars="$cars" :trashed="$trashed" />
    </div>
  </div>
</x-layouts.panel>
