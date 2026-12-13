<x-layouts.panel :title="'Pemesanan '.$booking->booking_code">
  @php
    $pending = $booking->booking_status === \App\Enums\BookingStatus::Pending;
    $approved = $booking->booking_status === \App\Enums\BookingStatus::Approved;
    $message = 'Halo '.$booking->customer->name.', pemesanan '.$booking->booking_code.' ('.$booking->car->name.', '
        .$booking->start_at->format('d/m/Y H:i').') berstatus: '.$booking->booking_status->label().'.';
    $rupiah = fn ($value) => 'Rp'.number_format($value, 0, ',', '.');
  @endphp
  <div class="page">
    <header class="page-head">
      <div>
        <h1>{{ $booking->booking_code }}</h1>
        <p><a class="link" href="{{ route('admin.bookings.index') }}">&larr; Kembali ke daftar</a></p>
      </div>
      <x-panel.booking-status :status="$booking->booking_status" />
    </header>

    <div class="cols">
      <section class="panel">
        <div class="panel-head">
          <h2>Pelanggan</h2>
          <a class="btn small" target="_blank" rel="noopener"
             href="https://wa.me/{{ \App\Support\Phone::international($booking->customer->phone) }}?text={{ rawurlencode($message) }}">Hubungi via WhatsApp</a>
        </div>
        <dl>
          <dt>Nama</dt><dd>{{ $booking->customer->name }}</dd>
          <dt>WhatsApp</dt><dd>{{ $booking->customer->phone }}</dd>
          <dt>Alamat</dt><dd>{{ $booking->customer->address }}</dd>
        </dl>
      </section>

      <section class="panel">
        <div class="panel-head"><h2>Rincian Sewa</h2></div>
        <dl>
          <dt>Mobil</dt><dd>{{ $booking->car->name }} <span class="plate">{{ $booking->car->license_plate }}</span></dd>
          <dt>Layanan</dt><dd>{{ $booking->rental_type->label() }}</dd>
          <dt>Mulai</dt><dd>{{ $booking->start_at->format('d/m/Y H:i') }}</dd>
          <dt>Selesai</dt><dd>{{ $booking->end_at->format('d/m/Y H:i') }}</dd>
          <dt>Ambil</dt><dd>{{ $booking->pickup_location }}</dd>
          <dt>Kembali</dt><dd>{{ $booking->return_location }}</dd>
          <dt>Mobil</dt><dd>{{ $booking->total_days }} hari &times; {{ $rupiah($booking->price_per_day) }}</dd>
          @if ($booking->driver_fee_total > 0)
            <dt>Sopir</dt><dd>{{ $booking->total_days }} hari &times; {{ $rupiah($booking->driver_fee_per_day) }}</dd>
          @endif
          <dt>Total</dt><dd><b>{{ $rupiah($booking->total_price) }}</b></dd>
        </dl>
      </section>
    </div>

    @if ($overlaps->isNotEmpty())
      <section class="panel">
        <div class="panel-head"><h2>Jadwal yang Bertabrakan</h2></div>
        <ul class="plain">
          @foreach ($overlaps as $other)
            <li>
              <a class="link" href="{{ route('admin.bookings.show', $other) }}">{{ $other->booking_code }}</a>
              {{ $other->customer->name }}, {{ $other->start_at->format('d/m H:i') }} - {{ $other->end_at->format('d/m H:i') }}
              <x-panel.booking-status :status="$other->booking_status" />
            </li>
          @endforeach
        </ul>
      </section>
    @endif

    @can('bookings.approve')
      @if ($pending || $approved)
        <section class="panel">
          <div class="panel-head"><h2>Keputusan</h2></div>
          @if ($pending)
            @if ($booking->rental_type === \App\Enums\RentalType::SelfDrive)
              <p class="muted">Lepas kunci: pastikan KTP dan SIM pelanggan sudah diperiksa sebelum menyetujui.</p>
            @else
              <p class="muted">Dengan sopir: pastikan ada sopir untuk jadwal ini. Penugasan di sistem dibuat di tahap 9.</p>
            @endif
            <form method="POST" action="{{ route('admin.bookings.approve', $booking) }}" data-confirm="Setujui pemesanan {{ $booking->booking_code }}?">
              @csrf
              <button class="btn">Setujui Pemesanan</button>
            </form>
          @endif

          <form class="decide" method="POST" action="{{ route('admin.bookings.cancel', $booking) }}">
            @csrf
            <label>Alasan penolakan atau pembatalan (terlihat oleh pelanggan)
              <textarea name="reason" rows="2" maxlength="500" required>{{ old('reason') }}</textarea></label>
            <div>
              @if ($pending)
                <button class="btn dark" formaction="{{ route('admin.bookings.reject', $booking) }}">Tolak</button>
              @endif
              <button class="btn ghost">Batalkan</button>
            </div>
          </form>
        </section>
      @endif
    @endcan

    <section class="panel">
      <div class="panel-head"><h2>Riwayat Status</h2></div>
      <ul class="plain">
        @foreach ($booking->statusHistories->sortBy('id') as $history)
          <li>
            <span class="muted">{{ $history->created_at?->format('d/m/Y H:i') }}</span>
            <b>{{ \App\Enums\BookingStatus::from($history->new_status)->label() }}</b>
            oleh {{ $history->changer?->name ?? 'Pelanggan' }}
            @if ($history->description) <span class="muted">({{ $history->description }})</span> @endif
          </li>
        @endforeach
      </ul>
    </section>
  </div>
</x-layouts.panel>
