<div class="figures">
  <div class="panel figure"><span>Pendapatan</span><b>{{ $rupiah($totals['income']) }}</b>
    <small>Pembayaran terverifikasi{{ $totals['refunds'] ? ', sudah dikurangi refund '.$rupiah($totals['refunds']) : '' }}</small></div>
  <div class="panel figure"><span>Pengeluaran</span><b>{{ $rupiah($totals['expense']) }}</b><small>Biaya yang dicatat</small></div>
  <div class="panel figure"><span>Estimasi keuntungan</span><b @class(['late' => $totals['profit'] < 0])>{{ $rupiah($totals['profit']) }}</b>
    <small>{{ $totals['profit'] < 0 ? 'Rugi: pengeluaran lebih besar' : 'Pendapatan dikurangi pengeluaran' }}</small></div>
  <div class="panel figure"><span>Nilai kontrak</span><b>{{ $rupiah($totals['contract']) }}</b><small>{{ $totals['bookings'] }} sewa mulai pada periode ini</small></div>
</div>
