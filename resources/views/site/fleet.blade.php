<x-layouts.site :site="$site" title="Armada">
      <div class="subpage-hero">
        <div class="wrap">
          <p class="sub">Armada &amp; Hasil Pencarian</p>
          <h1>Semua kendaraan tersedia</h1>
          <p class="lead-sub">Pilih jadwal mulai, jadwal selesai, dan jenis layanan untuk menyesuaikan hasil pencarian,
            lalu klik Pesan pada mobil pilihan Anda.</p>
        </div>
      </div>
      <div class="subpage">
        <div class="wrap">
          <form class="search-bar" action="{{ route('fleet') }}" method="get" data-search novalidate>
            <div class="field">
              <div class="field-in"><label for="a-start">Tanggal &amp; Jam Mulai</label><input id="a-start" name="mulai"
                  type="datetime-local" value="{{ request('mulai') }}" min="{{ now()->format('Y-m-d\TH:i') }}"></div>
            </div>
            <div class="field">
              <div class="field-in"><label for="a-end">Tanggal &amp; Jam Selesai</label><input id="a-end" name="selesai"
                  type="datetime-local" value="{{ request('selesai') }}" min="{{ now()->format('Y-m-d\TH:i') }}"></div>
            </div>
            <div class="field">
              <div class="field-in"><label for="a-service">Jenis Layanan</label><select id="a-service" name="layanan">
                  <option value="self_drive" @selected(request('layanan') === 'self_drive')>Lepas kunci</option>
                  <option value="with_driver" @selected(request('layanan') === 'with_driver')>Dengan sopir</option>
                </select></div>
            </div>
            @if ($category)<input type="hidden" name="kategori" value="{{ $category }}">@endif
            <button class="btn" type="submit">Cari Mobil</button>
            <p class="msg" role="status">{{ $searchError }}</p>
          </form>
          <div class="filter-row">
            <div class="pills" role="group" aria-label="Filter kategori mobil">
              <a href="{{ route('fleet', $query) }}" @class(['pill', 'active' => ! $category])>Semua</a>
              @foreach ($categories as $item)
                <a href="{{ route('fleet', $query + ['kategori' => $item->slug]) }}" @class(['pill', 'active' => $category === $item->slug])>{{ $item->name }}</a>
              @endforeach
            </div>
            <div class="search-info">
              <span class="search-tag">{{ $summary }}</span>
              @if (request()->query())<a class="link-btn" href="{{ route('fleet') }}">Reset pencarian</a>@endif
            </div>
          </div>
          <div class="cars">
            @forelse ($cars as $car)
              <x-site.car-card :car="$car" :query="$query" />
            @empty
              <p>Belum ada mobil pada kategori ini.</p>
            @endforelse
          </div>
        </div>
      </div>
</x-layouts.site>
