@extends('pdf.layout')
@section('title', 'Laporan '.$period->label())
@section('content')
@php $rupiah = fn ($n) => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.'); @endphp
<table class="head"><tr>
  <td style="width:64px;padding-right:14px">@if ($logo = \App\Support\Pdf::logo())<img src="{{ $logo }}" width="64" height="56" alt="">@endif</td>
  <td>
    <h1>{{ $site['name'] }}</h1>
    <div style="font-size:14px;font-weight:bold;margin-top:3px">Laporan {{ $period->label() }}</div>
    <div class="muted small">Dibuat {{ now()->format('d/m/Y H:i') }}. Pendapatan = pembayaran terverifikasi (menurut tanggal verifikasi) dikurangi refund.</div>
  </td>
</tr></table>

<h2>Ringkasan</h2>
<table>
  <tr><td style="width:55%">Pendapatan</td><td class="right"><b>{{ $rupiah($totals['income']) }}</b></td></tr>
  <tr><td>Pengeluaran</td><td class="right">{{ $rupiah($totals['expense']) }}</td></tr>
  <tr><td>Estimasi keuntungan</td><td class="right"><b>{{ $rupiah($totals['profit']) }}</b></td></tr>
  <tr><td>Nilai kontrak ({{ $totals['bookings'] }} sewa mulai pada periode ini)</td><td class="right">{{ $rupiah($totals['contract']) }}</td></tr>
  @if ($totals['refunds'])<tr><td>Refund (sudah dikurangi dari pendapatan)</td><td class="right">{{ $rupiah($totals['refunds']) }}</td></tr>@endif
</table>

<h2>Pengeluaran per kategori</h2>
<table>
  <thead><tr><th>Kategori</th><th class="right">Jumlah</th></tr></thead>
  <tbody>
    @forelse ($categories as $label => $amount)
      <tr><td>{{ $label }}</td><td class="right">{{ $rupiah($amount) }}</td></tr>
    @empty
      <tr><td colspan="2" class="muted">Belum ada pengeluaran.</td></tr>
    @endforelse
  </tbody>
</table>

<h2>Performa mobil</h2>
<table>
  <thead><tr><th>Mobil</th><th>Disewa</th><th>Hari</th><th class="right">Pendapatan</th><th class="right">Biaya</th><th class="right">Selisih</th></tr></thead>
  <tbody>
    @foreach ($cars as $car)
      <tr><td>{{ $car['name'] }} ({{ $car['plate'] }})</td><td>{{ $car['rentals'] }}</td><td>{{ $car['days'] }}</td>
        <td class="right">{{ $rupiah($car['income']) }}</td><td class="right">{{ $rupiah($car['expense']) }}</td><td class="right">{{ $rupiah($car['income'] - $car['expense']) }}</td></tr>
    @endforeach
  </tbody>
</table>

<h2>Performa sopir</h2>
<table>
  <thead><tr><th>Sopir</th><th>Penugasan</th><th>Selesai</th><th>Berjalan</th><th>Ditolak</th><th>Dibatalkan</th></tr></thead>
  <tbody>
    @forelse ($drivers as $driver)
      <tr><td>{{ $driver['name'] }}</td><td>{{ $driver['total'] }}</td><td>{{ $driver['completed'] }}</td><td>{{ $driver['active'] }}</td><td>{{ $driver['rejected'] }}</td><td>{{ $driver['cancelled'] }}</td></tr>
    @empty
      <tr><td colspan="6" class="muted">Belum ada sopir.</td></tr>
    @endforelse
  </tbody>
</table>

<h2>Pembayaran terverifikasi</h2>
<table class="small">
  <thead><tr><th>Tanggal</th><th>Kode</th><th>Booking</th><th>Pelanggan</th><th>Jenis</th><th>Metode</th><th class="right">Jumlah</th></tr></thead>
  <tbody>
    @forelse ($payments as $payment)
      <tr>
        <td>{{ $payment->verified_at?->format('d/m/Y') }}</td><td>{{ $payment->payment_code }}</td><td>{{ $payment->booking->booking_code }}</td>
        <td>{{ $payment->booking->customer->name }}</td><td>{{ $payment->payment_type->label() }}</td><td>{{ $payment->payment_method->label() }}</td>
        <td class="right">{{ $payment->payment_type === \App\Enums\PaymentType::Refund ? '-' : '' }}{{ $rupiah($payment->amount) }}</td>
      </tr>
    @empty
      <tr><td colspan="7" class="muted">Belum ada pembayaran pada periode ini.</td></tr>
    @endforelse
  </tbody>
</table>

<h2>Pengeluaran</h2>
<table class="small">
  <thead><tr><th>Tanggal</th><th>Kategori</th><th>Mobil</th><th>Keterangan</th><th class="right">Jumlah</th></tr></thead>
  <tbody>
    @forelse ($expenses as $expense)
      <tr><td>{{ $expense->expense_date->format('d/m/Y') }}</td><td>{{ $expense->category->label() }}</td><td>{{ $expense->car?->name ?? 'Umum' }}</td><td>{{ $expense->description }}</td><td class="right">{{ $rupiah($expense->amount) }}</td></tr>
    @empty
      <tr><td colspan="5" class="muted">Belum ada pengeluaran pada periode ini.</td></tr>
    @endforelse
  </tbody>
</table>
@endsection
