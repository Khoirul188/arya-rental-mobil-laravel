<x-layouts.site :site="$site" title="Cek Pemesanan">
  <div class="subpage-hero">
    <div class="wrap">
      <p class="sub">Cek Pemesanan</p>
      <h1>Pantau status booking Anda</h1>
      <p class="lead-sub">Masukkan kode booking dan nomor WhatsApp yang dipakai saat memesan.</p>
    </div>
  </div>
  <div class="subpage">
    <div class="wrap">
      <div class="check-card">
        <form class="check-form" method="POST" action="{{ route('booking.check') }}" novalidate>
          @csrf
          <input type="text" name="code" value="{{ $code }}" maxlength="20" placeholder="Kode booking" aria-label="Kode booking" autocomplete="off" required>
          <input type="tel" name="phone" value="{{ $phone }}" maxlength="20" placeholder="Nomor WhatsApp" aria-label="Nomor WhatsApp" required>
          <button class="btn" type="submit">Cek Status</button>
        </form>
        @if ($errors->any())
          <p class="msg" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($searched && ! $booking)
          <div class="wa-note">Data tidak ditemukan. Periksa kembali kode booking dan nomor WhatsApp Anda.</div>
        @elseif ($booking)
          @php
            $tone = match ($booking->booking_status->value) {
                'approved', 'completed' => 'ok',
                'pending' => '',
                default => 'bad',
            };
            $reason = in_array($booking->booking_status->value, ['rejected', 'cancelled', 'no_show'], true)
                ? $booking->statusHistories->sortByDesc('id')->first()?->description
                : null;
          @endphp
          <div class="confirm-box">
            <span class="status-badge {{ $tone }}">Status: {{ $booking->booking_status->label() }}</span>
            <div class="booking-code">{{ $booking->booking_code }}</div>
            @if ($reason)
              <div class="wa-note">Alasan: {{ $reason }}</div>
            @endif
            <x-site.booking-summary :booking="$booking" />
            @if ($booking->booking_status->value === 'approved' || $booking->payments()->exists())
              <div class="actions">
                <a class="btn" href="{{ route('booking.payment', $booking->access_token) }}" rel="noreferrer">Pembayaran &amp; unggah bukti</a>
              </div>
            @endif
          </div>
        @endif
      </div>
    </div>
  </div>
</x-layouts.site>
