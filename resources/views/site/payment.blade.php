<x-layouts.site :site="$site" title="Pembayaran">
  @php $rupiah = fn ($value) => 'Rp'.number_format($value, 0, ',', '.'); @endphp
  <div class="subpage-hero">
    <div class="wrap">
      <p class="sub">Pembayaran</p>
      <h1>{{ $booking->booking_code }}</h1>
      <p class="lead-sub">{{ $booking->car->name }}, {{ $booking->start_at->format('d/m/Y H:i') }} sampai {{ $booking->end_at->format('d/m/Y H:i') }}</p>
    </div>
  </div>
  <div class="subpage">
    <div class="wrap">
      <div class="check-card">
        <div class="confirm-box">
          <span class="status-badge {{ $booking->booking_status->value === 'approved' ? 'ok' : ($booking->booking_status->value === 'pending' ? '' : 'bad') }}">Status: {{ $booking->booking_status->label() }}</span>
          <div class="summary-list">
            <div><span>Total sewa</span><b>{{ $rupiah($summary['rent']) }}</b></div>
            @if ($summary['fees'] > 0)
              <div><span>Denda &amp; biaya tambahan</span><b>{{ $rupiah($summary['fees']) }}</b></div>
            @endif
            <div><span>Sudah diterima</span><b>{{ $rupiah($summary['net']) }}</b></div>
            @if ($booking->booking_status->value === 'approved')
              <div><span>Sisa tagihan</span><b>{{ $summary['remaining'] > 0 ? $rupiah($summary['remaining']) : 'Lunas' }}</b></div>
              @if ($summary['net'] === 0 && $booking->payment_due_at)
                <div><span>Bayar paling lambat</span><b>{{ $booking->payment_due_at->format('d/m/Y H:i') }}</b></div>
              @endif
            @endif
          </div>

          @if (session('sent'))
            <p class="notice" role="status">Bukti terkirim.</p>
          @endif
          @if ($errors->any())
            <p class="msg" role="alert">{{ $errors->first() }}</p>
          @endif

          @if ($waiting)
            <p class="notice">Bukti Anda sedang diperiksa Admin. Muat ulang halaman ini untuk melihat hasilnya.</p>
          @elseif ($options && $banks === '')
            <p class="notice">Rekening belum diatur. Hubungi Admin untuk cara membayar.</p>
          @elseif ($options)
            <div class="bank"><span>Transfer ke</span><b>{!! nl2br(e($banks)) !!}</b></div>
            <form class="pay-form" method="POST" action="{{ route('booking.payment.store', $booking->access_token) }}" enctype="multipart/form-data" data-once>
              @csrf
              <fieldset>
                <legend>Nominal yang ditransfer</legend>
                @foreach ($options as $type => $amount)
                  <label><input type="radio" name="type" value="{{ $type }}" @checked($loop->first) required>
                    {{ \App\Enums\PaymentType::from($type)->label() }}: <b>{{ $rupiah($amount) }}</b></label>
                @endforeach
              </fieldset>
              <div class="form-group">
                <label for="proof">Bukti transfer (foto atau PDF, maks. 4 MB)</label>
                <input id="proof" type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" data-shrink required>
              </div>
              <button class="btn" type="submit">Kirim Bukti</button>
            </form>
            <p class="wa-note">Ingin bayar tunai? Hubungi Admin.</p>
          @elseif ($booking->booking_status->value === 'pending')
            <p class="notice">Pembayaran dibuka setelah pemesanan disetujui Admin.</p>
          @elseif ($booking->booking_status->value === 'no_show')
            <p class="notice">Pemesanan ditandai tidak datang. DP tidak dikembalikan sesuai ketentuan. Hubungi Admin jika ada kekeliruan.</p>
          @elseif ($booking->booking_status->value === 'expired')
            <p class="notice">Batas pembayaran sudah lewat. Silakan buat pemesanan baru.</p>
          @endif

          @if ($booking->payments->isNotEmpty())
            <ul class="pay-history">
              @foreach ($booking->payments->sortBy('id') as $payment)
                <li>
                  <b>{{ $payment->payment_type->label() }} {{ $rupiah($payment->amount) }}</b>
                  <span>{{ $payment->payment_date->format('d/m/Y H:i') }} &middot; {{ $payment->payment_status->label() }}</span>
                  @if ($payment->payment_status->value === 'rejected') <span>Alasan: {{ $payment->notes }}</span> @endif
                </li>
              @endforeach
            </ul>
          @endif

          <div class="actions">
            @if (in_array($booking->booking_status->value, ['approved', 'completed'], true))
              <a class="btn" href="{{ route('booking.invoice', $booking->access_token) }}" rel="noreferrer">Invoice PDF</a>
            @endif
            @if ($summary['paid'] > 0)
              <a class="btn" href="{{ route('booking.receipt', $booking->access_token) }}" rel="noreferrer">Kuitansi</a>
            @endif
            @if ($site['whatsapp'])
              <a class="btn dark" target="_blank" rel="noopener noreferrer"
                 href="https://wa.me/{{ $site['whatsapp'] }}?text={{ rawurlencode('Halo, saya ingin bertanya tentang pembayaran '.$booking->booking_code) }}">Hubungi Admin</a>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</x-layouts.site>
