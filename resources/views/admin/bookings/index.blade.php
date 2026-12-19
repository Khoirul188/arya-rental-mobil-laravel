<x-layouts.panel title="Pemesanan">
  <div class="page">
    <header class="page-head">
      <div><h1>Pemesanan</h1><p>Periksa pengajuan, lalu setujui atau tolak.</p></div>
      @can('bookings.approve')
        <a class="btn" href="{{ route('admin.bookings.create') }}">+ Pemesanan Baru</a>
      @endcan
    </header>

    <div class="panel">
      <nav class="tabs" aria-label="Filter status">
        <a @class(['tab', 'active' => ! $status]) href="{{ route('admin.bookings.index', ['q' => $search ?: null]) }}">Semua <b>{{ $counts->sum() }}</b></a>
        @foreach (\App\Enums\BookingStatus::cases() as $item)
          <a @class(['tab', 'active' => $status === $item]) href="{{ route('admin.bookings.index', ['status' => $item->value, 'q' => $search ?: null]) }}">{{ $item->label() }} <b>{{ $counts[$item->value] ?? 0 }}</b></a>
        @endforeach
      </nav>

      <form class="filters" method="GET" action="{{ route('admin.bookings.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari kode, nama, atau nomor WhatsApp" aria-label="Cari">
        @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
        <button class="btn small">Cari</button>
      </form>

      <div class="table-wrap">
        <table>
          <thead><tr><th>Kode</th><th>Pelanggan</th><th>Mobil</th><th>Jadwal</th><th>Total</th><th>Status</th><th><span class="sr">Aksi</span></th></tr></thead>
          <tbody>
            @forelse ($bookings as $booking)
              <tr>
                <td data-label="Kode"><span class="plate">{{ $booking->booking_code }}</span></td>
                <td data-label="Pelanggan"><span><b>{{ $booking->customer->name }}</b><br><small class="muted">{{ $booking->customer->phone }}</small></span></td>
                <td data-label="Mobil"><span>{{ $booking->car->name }}<br><small class="muted">{{ $booking->rental_type->label() }}</small></span></td>
                <td data-label="Jadwal"><span>{{ $booking->start_at->format('d/m/y H:i') }}<br><small class="muted">s.d. {{ $booking->end_at->format('d/m/y H:i') }}</small></span></td>
                <td data-label="Total">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</td>
                <td data-label="Status"><x-panel.booking-status :status="$booking->booking_status" /></td>
                <td class="actions"><a class="btn small" href="{{ route('admin.bookings.show', $booking) }}">Detail</a></td>
              </tr>
            @empty
              <tr><td colspan="7" class="empty">Belum ada pemesanan.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $bookings->links('admin.pagination') }}
    </div>
  </div>
</x-layouts.panel>
