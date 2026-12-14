@php $rupiah = fn ($n) => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.'); @endphp
<x-layouts.panel title="Dashboard Pemilik">
  <div class="page">
    <header class="page-head">
      <div><h1>Ringkasan Usaha</h1><p>Uang: {{ now()->locale('id')->translatedFormat('F Y') }}. Operasional: kondisi saat ini.</p></div>
      <a class="btn" href="{{ route('reports') }}">Buka Laporan</a>
    </header>

    @include('reports.money')

    <section class="panel">
      <div class="panel-head"><h2>Operasional sekarang</h2></div>
      <dl class="money">
        <dt>Mobil sedang disewa</dt><dd>{{ $now['rented'] }} dari {{ $now['cars'] }}</dd>
        <dt>Terlambat kembali</dt><dd @class(['late' => $now['late'] > 0])>{{ $now['late'] }}</dd>
        <dt>Mobil dalam perawatan</dt><dd>{{ $now['maintenance'] }}</dd>
        <dt>Pemesanan menunggu persetujuan</dt><dd>{{ $now['pending'] }}</dd>
        <dt>Disetujui, belum diambil</dt><dd>{{ $now['upcoming'] }}</dd>
        <dt>Tagihan belum lunas</dt><dd>{{ $rupiah($now['unpaid']) }} ({{ $now['unpaidCount'] }} pemesanan)</dd>
      </dl>
    </section>

    @include('reports.monthly')
  </div>
</x-layouts.panel>
