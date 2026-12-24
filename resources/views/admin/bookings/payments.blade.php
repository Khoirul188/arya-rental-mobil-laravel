<section class="panel" id="pembayaran">
  <div class="panel-head">
    <h2>Pembayaran</h2>
    <span>
      <a class="btn small ghost" href="{{ route('admin.bookings.invoice', $booking) }}">Invoice PDF</a>
      @if ($summary['paid'] > 0)
        <a class="btn small ghost" href="{{ route('admin.bookings.receipt', $booking) }}" target="_blank" rel="noopener">Kuitansi</a>
      @endif
    </span>
  </div>

  <dl class="money">
    <dt>Total sewa</dt><dd>{{ $rupiah($summary['rent']) }}</dd>
    @if ($summary['fees'] > 0)
      <dt>Biaya tambahan</dt><dd>{{ $rupiah($summary['fees']) }}</dd>
    @endif
    <dt>Diterima</dt><dd>{{ $rupiah($summary['paid']) }}</dd>
    @if ($summary['refunded'] > 0)
      <dt>Dikembalikan</dt><dd>{{ $rupiah($summary['refunded']) }}</dd>
    @endif
    @if ($approved)
      <dt>Sisa tagihan</dt><dd><b>{{ $summary['remaining'] > 0 ? $rupiah($summary['remaining']) : 'Lunas' }}</b></dd>
      @if ($summary['net'] === 0 && $booking->payment_due_at)
        <dt>Batas bayar</dt><dd>{{ $booking->payment_due_at->format('d/m/Y H:i') }}</dd>
      @endif
    @elseif ($summary['net'] > 0)
      <dt>Perlu diurus</dt><dd><b>{{ $rupiah($summary['net']) }}</b> belum dikembalikan</dd>
    @endif
  </dl>

  @if ($booking->payments->isNotEmpty())
    <ul class="plain pay-list">
      @foreach ($booking->payments->sortBy('id') as $payment)
        <li>
          <div>
            <b>{{ $payment->payment_type->label() }} {{ $rupiah($payment->amount) }}</b>
            <span class="muted">&middot; {{ $payment->payment_method->label() }} &middot; {{ $payment->payment_date->format('d/m/Y H:i') }}</span>
            <x-panel.payment-status :status="$payment->payment_status" />
            @if ($payment->proof_image)
              @can('payments.verify')
                <a class="link" href="{{ route('admin.payments.proof', $payment) }}" target="_blank" rel="noopener">Lihat bukti</a>
              @endcan
            @endif
            @if ($payment->verifier) <span class="muted">&middot; oleh {{ $payment->verifier->name }}</span> @endif
            @if ($payment->notes) <div class="muted">{{ $payment->notes }}</div> @endif
          </div>
          @can('payments.verify')
            @if ($payment->payment_status === \App\Enums\PaymentStatus::Pending)
              <div class="verify">
                <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" data-confirm="Uang {{ $rupiah($payment->amount) }} sudah benar-benar masuk?">
                  @csrf
                  <button class="btn small">Verifikasi</button>
                </form>
                <form method="POST" action="{{ route('admin.payments.reject', $payment) }}">
                  @csrf
                  <input type="text" name="reason" maxlength="500" placeholder="Alasan jika ditolak" aria-label="Alasan penolakan" required>
                  <button class="btn small dark">Tolak</button>
                </form>
              </div>
            @endif
          @endcan
        </li>
      @endforeach
    </ul>
  @endif

  @can('payments.record')
    @php
      $canRecord = $approved && $summary['remaining'] > 0 && ! $booking->payments->contains('payment_status', \App\Enums\PaymentStatus::Pending);
      $canRefund = ! $approved && ! $pending && \App\Services\PaymentService::refundable($booking) > 0 && auth()->user()->can('payments.verify');
    @endphp
    @if ($canRecord || $canRefund)
      <form class="form record" method="POST" enctype="multipart/form-data" data-confirm="Simpan? Catatan uang tidak bisa dihapus."
            action="{{ route($canRecord ? 'admin.bookings.payments.store' : 'admin.bookings.payments.refund', $booking) }}">
        @csrf
        <p class="full"><b>{{ $canRecord ? 'Catat uang yang sudah diterima' : 'Catat pengembalian dana' }}</b></p>
        @if ($canRecord)
          @php
            $first = $summary['net'] === 0;
            $dpOffer = $first && $summary['dp'] < $summary['remaining'];
            $choice = old('choice', $dpOffer ? 'dp' : 'full');
          @endphp
          <label class="full">Nominal yang diterima
            <select name="choice" data-choice>
              @if ($dpOffer)<option value="dp" @selected($choice === 'dp')>DP {{ $rupiah($summary['dp']) }}</option>@endif
              <option value="full" @selected($choice === 'full')>{{ $first ? 'Bayar penuh' : 'Pelunasan' }} {{ $rupiah($summary['remaining']) }}</option>
              <option value="custom" @selected($choice === 'custom')>Nominal lain (misalnya DP hasil negosiasi)</option>
            </select></label>
          <label class="full" data-custom>Nominal (Rp)<input type="number" name="amount" min="1" max="{{ $summary['remaining'] }}" value="{{ old('amount') }}"></label>
        @else
          <label>Nominal (Rp)<input type="number" name="amount" min="1" max="{{ \App\Services\PaymentService::refundable($booking) }}" value="{{ old('amount') }}" required></label>
        @endif
        <label>Metode
          <select name="method" data-method>
            @foreach (collect(\App\Enums\PaymentMethod::cases())->reject(fn ($m) => $m === \App\Enums\PaymentMethod::Guarantee) as $method)
              <option value="{{ $method->value }}" @selected(old('method', 'cash') === $method->value)>{{ $method->label() }}</option>
            @endforeach
          </select>
        </label>
        <label class="full" data-proof>Bukti transfer (foto atau PDF, maks. 4 MB)
          <input type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" data-shrink></label>
        <label class="full">Catatan {{ $canRecord ? '(wajib jika nominal lain)' : '(opsional)' }}<input type="text" name="note" value="{{ old('note') }}" maxlength="500"></label>
        <div class="full"><button class="btn">Simpan</button></div>
      </form>
    @endif
  @endcan
</section>
