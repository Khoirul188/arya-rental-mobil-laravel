<x-layouts.site :site="$site" title="Pemesanan Diterima">
  <div class="subpage-hero">
    <div class="wrap">
      <p class="sub">Pemesanan Diterima</p>
      <h1>Simpan kode booking Anda</h1>
      <p class="lead-sub">Pengajuan Anda menunggu pemeriksaan Admin. Kami akan menghubungi lewat WhatsApp.</p>
    </div>
  </div>
  <div class="subpage">
    <div class="wrap">
      <div class="check-card">
        <div class="confirm-box">
          <span class="status-badge">Status: {{ $booking->booking_status->label() }}</span>
          <div>Kode Booking Anda:</div>
          <div class="booking-code">{{ $booking->booking_code }}</div>
          <div class="wa-note">Kode ini dan nomor WhatsApp Anda dipakai untuk cek status. Pemesanan belum berlaku sebelum disetujui.</div>
          <x-site.booking-summary :booking="$booking" />
          <div class="actions">
            <a class="btn" href="{{ route('booking.status') }}">Cek Pemesanan</a>
            @if ($site['whatsapp'])
              <a class="btn dark" target="_blank" rel="noopener"
                href="https://wa.me/{{ $site['whatsapp'] }}?text={{ rawurlencode('Halo, saya sudah memesan dengan kode '.$booking->booking_code) }}">Hubungi Admin</a>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</x-layouts.site>
