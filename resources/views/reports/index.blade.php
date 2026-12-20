@php $rupiah = fn ($n) => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.'); @endphp
<x-layouts.panel title="Laporan">
  <div class="page">
    <header class="page-head">
      <div><h1>Laporan</h1><p>{{ $period->label() }}</p></div>
      <div class="no-print">
        @php $range = ['dari' => $period->from->format('Y-m-d'), 'sampai' => $period->to->format('Y-m-d')]; @endphp
        <a class="btn small" href="{{ route('reports.pdf', $range) }}">Unduh PDF</a>
        <a class="btn small ghost" href="{{ route('reports.excel', $range) }}">Unduh Excel</a>
      </div>
    </header>

    @include('reports.period', ['action' => route('reports')])
    @include('reports.money')
    @include('reports.monthly')

    <section class="panel">
      <div class="panel-head"><h2>Pengeluaran per kategori</h2></div>
      @forelse ($categories as $label => $amount)
        <div class="hbar">
          <span>{{ $label }}</span>
          <div><i style="width:{{ round($amount / max(1, $categories->max()) * 100, 1) }}%"></i></div>
          <b>{{ $rupiah($amount) }}</b>
        </div>
      @empty
        <p class="muted">Belum ada pengeluaran pada periode ini.</p>
      @endforelse
    </section>

    <section class="panel">
      <div class="panel-head"><h2>Performa mobil</h2><span class="muted">Urut dari pendapatan terbesar</span></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Mobil</th><th>Disewa</th><th>Hari sewa</th><th>Pendapatan</th><th>Biaya mobil</th><th>Selisih</th></tr></thead>
          <tbody>
            @forelse ($cars as $car)
              <tr>
                <td data-label="Mobil"><span><b>{{ $car['name'] }}</b><br><small class="muted">{{ $car['plate'] }}</small></span></td>
                <td data-label="Disewa">{{ $car['rentals'] }} kali</td>
                <td data-label="Hari sewa">{{ $car['days'] }}</td>
                <td data-label="Pendapatan">{{ $rupiah($car['income']) }}</td>
                <td data-label="Biaya mobil">{{ $rupiah($car['expense']) }}</td>
                <td data-label="Selisih">{{ $rupiah($car['income'] - $car['expense']) }}</td>
              </tr>
            @empty
              <tr><td colspan="6" class="empty">Belum ada mobil.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="panel">
      <div class="panel-head"><h2>Performa sopir</h2><span class="muted">Menurut tanggal mulai sewa</span></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Sopir</th><th>Penugasan</th><th>Selesai</th><th>Berjalan</th><th>Ditolak</th><th>Dibatalkan</th></tr></thead>
          <tbody>
            @forelse ($drivers as $driver)
              <tr>
                <td data-label="Sopir"><b>{{ $driver['name'] }}</b></td>
                <td data-label="Penugasan">{{ $driver['total'] }}</td>
                <td data-label="Selesai">{{ $driver['completed'] }}</td>
                <td data-label="Berjalan">{{ $driver['active'] }}</td>
                <td data-label="Ditolak">{{ $driver['rejected'] }}</td>
                <td data-label="Dibatalkan">{{ $driver['cancelled'] }}</td>
              </tr>
            @empty
              <tr><td colspan="6" class="empty">Belum ada sopir.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section class="panel">
      <div class="panel-head"><h2>Riwayat pembayaran</h2></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Diverifikasi</th><th>Pemesanan</th><th>Jenis</th><th>Metode</th><th>Jumlah</th></tr></thead>
          <tbody>
            @forelse ($payments as $payment)
              <tr>
                <td data-label="Diverifikasi">{{ $payment->verified_at->format('d/m/Y H:i') }}</td>
                <td data-label="Pemesanan"><span>{{ $payment->booking->booking_code }}<br><small class="muted">{{ $payment->booking->customer->name }}</small></span></td>
                <td data-label="Jenis">{{ $payment->payment_type->label() }}</td>
                <td data-label="Metode">{{ $payment->payment_method->label() }}</td>
                <td data-label="Jumlah">{{ $rupiah($payment->payment_type === \App\Enums\PaymentType::Refund ? -$payment->amount : $payment->amount) }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="empty">Belum ada pembayaran pada periode ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $payments->links('admin.pagination') }}
    </section>

    <section class="panel">
      <div class="panel-head"><h2>Riwayat pengeluaran</h2></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Tanggal</th><th>Kategori</th><th>Mobil</th><th>Keterangan</th><th>Jumlah</th></tr></thead>
          <tbody>
            @forelse ($expenses as $expense)
              <tr>
                <td data-label="Tanggal">{{ $expense->expense_date->format('d/m/Y') }}</td>
                <td data-label="Kategori">{{ $expense->category->label() }}</td>
                <td data-label="Mobil">{{ $expense->car?->name ?? 'Umum' }}</td>
                <td data-label="Keterangan">{{ $expense->description }}</td>
                <td data-label="Jumlah">{{ $rupiah($expense->amount) }}</td>
              </tr>
            @empty
              <tr><td colspan="5" class="empty">Belum ada pengeluaran pada periode ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $expenses->links('admin.pagination') }}
    </section>
  </div>
</x-layouts.panel>
