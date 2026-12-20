@props(['booking'])
{{-- Tanpa nama, alamat, atau nomor: halaman publik tidak menampilkan data pribadi. --}}
<div class="summary-list">
  <div><span>Mobil</span><b>{{ $booking->car->name }}</b></div>
  <div><span>Jenis Layanan</span><b>{{ $booking->rental_type->label() }}</b></div>
  <div><span>Jadwal Mulai</span><b>{{ $booking->start_at->format('d/m/Y H:i') }}</b></div>
  <div><span>Jadwal Selesai</span><b>{{ $booking->end_at->format('d/m/Y H:i') }}</b></div>
  <div><span>Lama Sewa</span><b>{{ $booking->total_days }} hari</b></div>
  @if ($booking->driver_fee_total > 0)
    <div><span>Biaya Sopir</span><b>Rp{{ number_format($booking->driver_fee_total, 0, ',', '.') }}</b></div>
  @endif
  @if ($booking->discount_amount > 0)
    <div><span>Promo {{ $booking->promo_code }}</span><b>-Rp{{ number_format($booking->discount_amount, 0, ',', '.') }}</b></div>
  @endif
  <div><span>Perkiraan Total</span><b>Rp{{ number_format($booking->total_price, 0, ',', '.') }}</b></div>
</div>
