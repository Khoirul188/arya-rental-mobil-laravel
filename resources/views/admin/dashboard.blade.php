<x-layouts.panel title="Dashboard">
  <div class="dash">
    <section class="stats">
      <header>
        <h1>Ringkasan Hari Ini</h1>
        <p>{{ now()->locale('id')->translatedFormat('l, d F Y H:i') }}</p>
      </header>

      <article class="card">
        <div class="card-head"><h2>Armada</h2><span class="chip">Unit</span></div>
        <p class="big">{{ $carCounts->sum() }} <small>mobil</small></p>
        <ul class="legend">
          @foreach (\App\Enums\CarStatus::cases() as $item)
            <li><x-panel.status :status="$item" /><b>{{ $carCounts[$item->value] ?? 0 }}</b></li>
          @endforeach
        </ul>
      </article>

      <article class="card">
        <div class="card-head"><h2>Pemesanan</h2><a class="chip" href="{{ route('admin.bookings.index', ['status' => $pending]) }}">Periksa</a></div>
        <p class="big">{{ $bookingCounts[$pending] ?? 0 }} <small>menunggu</small></p>
        <ul class="legend">
          <li><span>Disetujui</span><b>{{ $bookingCounts[$approved] ?? 0 }}</b></li>
          <li><span>Total pengajuan</span><b>{{ $bookingCounts->sum() }}</b></li>
        </ul>
      </article>

      @can('payments.verify')
        <article class="card">
          <div class="card-head"><h2>Pembayaran</h2><a class="chip" href="{{ route('admin.payments.index') }}">Periksa</a></div>
          <p class="big">{{ $unchecked }} <small>menunggu verifikasi</small></p>
          <ul class="legend">
            <li><span>Masuk bulan ini</span><b>Rp{{ number_format($income, 0, ',', '.') }}</b></li>
          </ul>
        </article>
      @endcan

      <article class="card">
        <div class="card-head"><h2>Harga Sewa</h2><span class="chip">Per hari</span></div>
        <p class="big mid">Rp{{ number_format($minPrice, 0, ',', '.') }}</p>
        <ul class="legend">
          <li><span>Tertinggi</span><b>Rp{{ number_format($maxPrice, 0, ',', '.') }}</b></li>
          <li><span>Tarif sopir</span><b>Rp{{ number_format($driverFee, 0, ',', '.') }}</b></li>
        </ul>
      </article>
    </section>

    <section class="main">
      <form class="search" method="GET" action="{{ route('admin.dashboard') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama mobil atau plat" aria-label="Cari mobil">
        @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
        <button class="btn small">Cari</button>
      </form>

      <div class="panel">
        <div class="panel-head">
          <h2>Status Armada</h2>
          <form method="GET" action="{{ route('admin.dashboard') }}">
            @if ($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
            <select name="status" data-autosubmit aria-label="Filter status">
              <option value="">Semua status</option>
              @foreach (\App\Enums\CarStatus::cases() as $item)
                <option value="{{ $item->value }}" @selected($status === $item)>{{ $item->label() }}</option>
              @endforeach
            </select>
            <noscript><button class="btn small">Filter</button></noscript>
          </form>
        </div>
        <x-panel.car-table :cars="$cars" />
      </div>
    </section>
  </div>
</x-layouts.panel>
