<x-layouts.panel title="Pembayaran">
  <div class="page">
    <header class="page-head">
      <div><h1>Pembayaran</h1><p>Cocokkan bukti dengan mutasi rekening sebelum memverifikasi.</p></div>
    </header>

    <div class="panel">
      <nav class="tabs" aria-label="Filter status">
        @foreach (\App\Enums\PaymentStatus::cases() as $item)
          <a @class(['tab', 'active' => $status === $item]) href="{{ route('admin.payments.index', ['status' => $item->value]) }}">{{ $item->label() }} <b>{{ $counts[$item->value] ?? 0 }}</b></a>
        @endforeach
      </nav>

      <div class="table-wrap">
        <table>
          <thead><tr><th>Kode</th><th>Pemesanan</th><th>Jenis</th><th>Nominal</th><th>Waktu</th><th><span class="sr">Aksi</span></th></tr></thead>
          <tbody>
            @forelse ($payments as $payment)
              <tr>
                <td data-label="Kode"><span class="plate">{{ $payment->payment_code }}</span></td>
                <td data-label="Pemesanan"><span><b>{{ $payment->booking->booking_code }}</b><br><small class="muted">{{ $payment->booking->customer->name }}</small></span></td>
                <td data-label="Jenis"><span>{{ $payment->payment_type->label() }}<br><small class="muted">{{ $payment->payment_method->label() }}</small></span></td>
                <td data-label="Nominal">Rp{{ number_format($payment->amount, 0, ',', '.') }}</td>
                <td data-label="Waktu">{{ $payment->payment_date->format('d/m/y H:i') }}</td>
                <td class="actions"><a class="btn small" href="{{ route('admin.bookings.show', $payment->booking) }}#pembayaran">Buka</a></td>
              </tr>
            @empty
              <tr><td colspan="6" class="empty">Tidak ada pembayaran.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $payments->links('admin.pagination') }}
    </div>
  </div>
</x-layouts.panel>
