<x-layouts.panel :title="'Pemesanan '.$booking->booking_code">
  @php
    $pending = $booking->booking_status === \App\Enums\BookingStatus::Pending;
    $approved = $booking->booking_status === \App\Enums\BookingStatus::Approved;
    $message = 'Halo '.$booking->customer->name.', pemesanan '.$booking->booking_code.' ('.$booking->car->name.', '
        .$booking->start_at->format('d/m/Y H:i').') berstatus: '.$booking->booking_status->label().'.';
    $rupiah = fn ($value) => 'Rp'.number_format($value, 0, ',', '.');

    // Setelah disetujui, pesan WhatsApp sekalian berisi tagihan dan tautan bayar.
    if ($approved && $summary['remaining'] > 0) {
        $message .= ' Sisa tagihan '.$rupiah($summary['remaining'])
            .($summary['net'] === 0 ? ' (DP minimal '.$rupiah($summary['dp']).')' : '')
            .($summary['net'] === 0 && $booking->payment_due_at ? ', dibayar paling lambat '.$booking->payment_due_at->format('d/m/Y H:i') : '')
            .'. Bayar dan unggah bukti di: '.route('booking.payment', $booking->access_token);
    }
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
          <dt>Nama</dt><dd>{{ $booking->customer->name }}@can('customers.view') <a class="link" href="{{ route('admin.customers.show', $booking->customer) }}">(riwayat)</a>@endcan</dd>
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
          @php $drv = $booking->rental_type === \App\Enums\RentalType::WithDriver; @endphp
          <dt>{{ $drv ? 'Penjemputan' : 'Ambil' }}</dt><dd>{{ $booking->pickup_location }}</dd>
          <dt>{{ $drv ? 'Tujuan' : 'Kembali' }}</dt><dd>{{ $booking->return_location }}</dd>
          <dt>Mobil</dt><dd>{{ $booking->total_days }} hari &times; {{ $rupiah($booking->price_per_day) }}</dd>
          @if ($booking->driver_fee_total > 0)
            <dt>Sopir</dt><dd>{{ $booking->total_days }} hari &times; {{ $rupiah($booking->driver_fee_per_day) }}</dd>
          @endif
          @if ($booking->discount_amount > 0)
            <dt>Promo</dt><dd>{{ $booking->promo_code ?: 'Diskon' }}: -{{ $rupiah($booking->discount_amount) }}</dd>
          @endif
          <dt>Total</dt><dd><b>{{ $rupiah($booking->total_price) }}</b></dd>
        </dl>
      </section>
    </div>

    @can('bookings.approve')
      @if ($booking->rental_type === \App\Enums\RentalType::SelfDrive)
        <section class="panel">
          <div class="panel-head"><h2>Dokumen Pelanggan</h2></div>
          <div class="docs">
            @foreach (\App\Models\BookingDocument::REQUIRED as $type => $label)
              @php $document = $booking->documents->firstWhere('document_type', $type); @endphp
              <figure>
                @if ($document)
                  <a href="{{ route('admin.bookings.document', [$booking, $document]) }}" target="_blank" rel="noopener">
                    <img src="{{ route('admin.bookings.document', [$booking, $document]) }}" alt="Foto {{ $label }}">
                  </a>
                  <figcaption>{{ $label }} &middot; {{ $document->verification_status === 'verified' ? 'Sudah diperiksa' : 'Belum diperiksa' }}</figcaption>
                @else
                  <figcaption>{{ $label }} belum diunggah</figcaption>
                @endif
              </figure>
            @endforeach
          </div>
          <p class="muted">Klik foto untuk memperbesar. Cocokkan nama dengan pemesan dan periksa masa berlaku SIM.</p>
        </section>
      @endif
    @endcan

    @if ($booking->rental_type === \App\Enums\RentalType::WithDriver && ($approved || $booking->driverAssignments->isNotEmpty()))
      @include('admin.bookings.driver')
    @endif

    @if ($approved || $booking->handover)
      @include('admin.bookings.rental')
    @endif

    @can('bookings.extend')
      @if ($approved && ! $booking->rentalReturn)
        <section class="panel">
          <div class="panel-head"><h2>Perpanjang Sewa</h2><span class="muted">Selesai sekarang {{ $booking->end_at->format('d/m/Y H:i') }}</span></div>
          <form class="form record" method="POST" action="{{ route('admin.bookings.extend', $booking) }}" data-confirm="Perpanjang sewa {{ $booking->booking_code }}? Total tagihan akan dihitung ulang.">
            @csrf
            <label>Jadwal selesai baru<input type="datetime-local" name="new_end_at" value="{{ old('new_end_at', $booking->end_at->copy()->addDay()->format('Y-m-d\TH:i')) }}" required></label>
            <div class="full"><button class="btn">Perpanjang</button></div>
            <p class="full muted">Harga memakai tarif yang tersimpan di pemesanan ini. Mobil dan sopir dicek ulang. Tidak bisa jika mobil sudah dipesan orang lain sesudahnya, atau sewa sudah lewat toleransi terlambat.</p>
          </form>
        </section>
      @endif
    @endcan

    @if ($approved || $booking->payments->isNotEmpty())
      @include('admin.bookings.payments')
    @endif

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
      @if ($pending || ($approved && ! $booking->handover))
        <section class="panel">
          <div class="panel-head"><h2>Keputusan</h2></div>
          @if ($pending)
            @if ($booking->rental_type === \App\Enums\RentalType::SelfDrive)
              <p class="muted">Lepas kunci: periksa foto KTP dan SIM di atas sebelum menyetujui.</p>
            @else
              <p class="muted">Dengan sopir: setelah disetujui, tugaskan sopirnya di bagian Sopir.</p>
            @endif
            <form method="POST" action="{{ route('admin.bookings.approve', $booking) }}" data-confirm="Setujui pemesanan {{ $booking->booking_code }}?{{ $booking->rental_type === \App\Enums\RentalType::SelfDrive ? ' Pastikan KTP dan SIM sudah diperiksa.' : '' }}">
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
            oleh {{ $history->changer?->name ?? ($history->new_status === 'expired' ? 'Sistem' : 'Pelanggan') }}
            @if ($history->description) <span class="muted">({{ $history->description }})</span> @endif
          </li>
        @endforeach
      </ul>
    </section>
  </div>
</x-layouts.panel>
