@php $rupiah = fn ($n) => 'Rp'.number_format($n, 0, ',', '.'); @endphp
<x-layouts.panel :title="$customer->name">
  <div class="page">
    <header class="page-head">
      <div>
        <h1>{{ $customer->name }}</h1>
        <p><a class="link" href="{{ route('admin.customers.index') }}">&larr; Kembali ke daftar pelanggan</a></p>
      </div>
      <a class="btn small" target="_blank" rel="noopener" href="https://wa.me/{{ \App\Support\Phone::international($customer->phone) }}">Hubungi via WhatsApp</a>
    </header>

    <div class="cols">
      <section class="panel">
        <div class="panel-head"><h2>Kontak</h2></div>
        <dl>
          <dt>WhatsApp</dt><dd>{{ $customer->phone }}</dd>
          <dt>Alamat</dt><dd>{{ $customer->address }}</dd>
          @if ($customer->email)<dt>Email</dt><dd>{{ $customer->email }}</dd>@endif
          @if ($names->count() > 1)<dt>Nama lain</dt><dd>{{ $names->implode(', ') }}</dd>@endif
          <dt>Pelanggan sejak</dt><dd>{{ $since->format('d/m/Y') }}</dd>
        </dl>
      </section>
      <section class="panel">
        <div class="panel-head"><h2>Ringkasan</h2></div>
        <dl>
          <dt>Total pemesanan</dt><dd>{{ $counts->sum() }}</dd>
          @foreach (\App\Enums\BookingStatus::cases() as $status)
            @if (($counts[$status->value] ?? 0) > 0)<dt>{{ $status->label() }}</dt><dd>{{ $counts[$status->value] }}</dd>@endif
          @endforeach
          <dt>Total dibayar</dt><dd><b>{{ $rupiah($paid) }}</b></dd>
        </dl>
      </section>
    </div>

    <section class="panel">
      <div class="panel-head"><h2>Riwayat sewa</h2></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Kode</th><th>Mobil</th><th>Jadwal</th><th>Total</th><th>Status</th></tr></thead>
          <tbody>
            @forelse ($bookings as $booking)
              <tr>
                <td data-label="Kode"><a class="link" href="{{ route('admin.bookings.show', $booking) }}"><span class="plate">{{ $booking->booking_code }}</span></a></td>
                <td data-label="Mobil"><span>{{ $booking->car->name }}<br><small class="muted">{{ $booking->rental_type->label() }}</small></span></td>
                <td data-label="Jadwal"><span>{{ $booking->start_at->format('d/m/y H:i') }}<br><small class="muted">s.d. {{ $booking->end_at->format('d/m/y H:i') }}</small></span></td>
                <td data-label="Total">{{ $rupiah($booking->total_price) }}</td>
                <td data-label="Status"><x-panel.booking-status :status="$booking->booking_status" /></td>
              </tr>
            @empty
              <tr><td colspan="5" class="empty">Belum ada pemesanan.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $bookings->links('admin.pagination') }}
    </section>
  </div>
</x-layouts.panel>
