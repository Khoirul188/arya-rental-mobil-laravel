<x-layouts.panel title="Serah Terima">
  <div class="page">
    <header class="page-head">
      <div><h1>Serah Terima</h1><p>Mobil yang keluar, akan diambil, dan yang baru kembali.</p></div>
    </header>

    @foreach ($groups as $title => $bookings)
      <div class="panel">
        <div class="panel-head"><h2>{{ $title }} ({{ $bookings->count() }})</h2></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Mobil</th><th>Jadwal</th><th><span class="sr">Aksi</span></th></tr></thead>
            <tbody>
              @forelse ($bookings as $booking)
                <tr>
                  <td data-label="Kode"><span class="plate">{{ $booking->booking_code }}</span></td>
                  <td data-label="Pelanggan"><span><b>{{ $booking->customer->name }}</b><br><small class="muted">{{ $booking->customer->phone }}</small></span></td>
                  <td data-label="Mobil"><span>{{ $booking->car->name }}<br><small class="muted">{{ $booking->car->license_plate }}</small></span></td>
                  <td data-label="Jadwal"><span>{{ $booking->start_at->format('d/m H:i') }} - {{ $booking->end_at->format('d/m H:i') }}
                    @if ($title === 'Sedang disewa' && $booking->end_at->isPast())<br><b class="late">Terlambat kembali</b>@endif</span></td>
                  <td class="actions"><a class="btn small" href="{{ route('admin.bookings.show', $booking) }}#{{ $title === 'Butuh sopir' ? 'sopir' : 'operasional' }}">Buka</a></td>
                </tr>
              @empty
                <tr><td colspan="5" class="empty">Tidak ada.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    @endforeach
  </div>
</x-layouts.panel>
