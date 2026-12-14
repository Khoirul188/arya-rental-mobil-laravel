@php $top = max(1, $monthly->max('income'), $monthly->max('expense')); @endphp
<section class="panel">
  <div class="panel-head">
    <h2>6 bulan terakhir</h2>
    <ul class="keys"><li><i class="in"></i> Pendapatan</li><li><i class="out"></i> Pengeluaran</li></ul>
  </div>
  <div class="months" aria-hidden="true">
    @foreach ($monthly as $month)
      <div class="month">
        <div class="bars">
          <i class="in" style="height:{{ round(max(0, $month['income']) / $top * 100, 1) }}%" title="{{ $month['label'] }}, pendapatan {{ $rupiah($month['income']) }}"></i>
          <i class="out" style="height:{{ round($month['expense'] / $top * 100, 1) }}%" title="{{ $month['label'] }}, pengeluaran {{ $rupiah($month['expense']) }}"></i>
        </div>
        <span>{{ $month['label'] }}</span>
      </div>
    @endforeach
  </div>
  {{-- Angka yang sama dalam tabel, agar terbaca tanpa grafik. --}}
  <details class="numbers">
    <summary>Lihat angka</summary>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Bulan</th><th>Pendapatan</th><th>Pengeluaran</th></tr></thead>
        <tbody>
          @foreach ($monthly as $month)
            <tr><td data-label="Bulan">{{ $month['label'] }}</td><td data-label="Pendapatan">{{ $rupiah($month['income']) }}</td><td data-label="Pengeluaran">{{ $rupiah($month['expense']) }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </details>
</section>
