@extends('pdf.layout')
@section('title', 'Invoice '.$booking->booking_code)
@section('content')
@php
  $rupiah = fn ($n) => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.');
  $verified = $booking->payments->where('payment_status', \App\Enums\PaymentStatus::Verified)->sortBy('id');
  $return = $booking->rentalReturn;
  $open = $booking->booking_status === \App\Enums\BookingStatus::Approved;
  $paid = $summary['remaining'] === 0 && $summary['net'] > 0;
@endphp
<table class="head">
  <tr>
    <td style="width:64px;padding-right:14px">
      @if ($logo = \App\Support\Pdf::logo())<img src="{{ $logo }}" width="64" height="56" alt="">@endif
    </td>
    <td>
      <h1>{{ $site['name'] }}</h1>
      <div>{{ $site['address'] }}</div>
      <div class="muted">WhatsApp {{ $site['phone'] }} &middot; {{ $site['email'] }}</div>
    </td>
    <td class="right">
      <div style="font-size:16px;font-weight:bold">INVOICE</div>
      <div>No. INV-{{ $booking->booking_code }}</div>
      <div class="muted">Tanggal {{ now()->format('d/m/Y') }}</div>
      <div style="margin-top:6px"><span class="badge {{ $paid ? 'ok' : '' }}">{{ $paid ? 'LUNAS' : ($open ? 'BELUM LUNAS' : strtoupper($booking->booking_status->label())) }}</span></div>
    </td>
  </tr>
</table>

<h2>Pelanggan</h2>
<div><b>{{ $booking->customer->name }}</b></div>
<div>{{ $booking->customer->phone }}</div>
<div>{{ $booking->customer->address }}</div>

<h2>Sewa</h2>
<table>
  <tr><td style="width:25%" class="muted">Mobil</td><td>{{ $booking->car->name }} ({{ $booking->car->license_plate }})</td></tr>
  <tr><td class="muted">Layanan</td><td>{{ $booking->rental_type->label() }}</td></tr>
  <tr><td class="muted">Mulai</td><td>{{ $booking->start_at->format('d/m/Y H:i') }}</td></tr>
  <tr><td class="muted">Selesai</td><td>{{ $booking->end_at->format('d/m/Y H:i') }}</td></tr>
  <tr><td class="muted">{{ $booking->rental_type === \App\Enums\RentalType::WithDriver ? 'Penjemputan' : 'Ambil' }}</td><td>{{ $booking->pickup_location }}</td></tr>
  <tr><td class="muted">{{ $booking->rental_type === \App\Enums\RentalType::WithDriver ? 'Tujuan' : 'Kembali' }}</td><td>{{ $booking->return_location }}</td></tr>
</table>

<h2>Rincian biaya</h2>
<table>
  <thead><tr><th>Keterangan</th><th class="right">Jumlah</th></tr></thead>
  <tbody>
    <tr><td>Sewa mobil: {{ $booking->total_days }} hari x {{ $rupiah($booking->price_per_day) }}</td><td class="right">{{ $rupiah($booking->total_days * $booking->price_per_day) }}</td></tr>
    @if ($booking->driver_fee_total > 0)
      <tr><td>Sopir: {{ $booking->total_days }} hari x {{ $rupiah($booking->driver_fee_per_day) }}</td><td class="right">{{ $rupiah($booking->driver_fee_total) }}</td></tr>
    @endif
    @if ($booking->discount_amount > 0)
      <tr><td>Diskon</td><td class="right">-{{ $rupiah($booking->discount_amount) }}</td></tr>
    @endif
    @if ($return)
      @foreach (['late_fee' => 'Denda terlambat', 'damage_fee' => 'Biaya kerusakan', 'outstation_fee' => 'Biaya luar kota', 'fuel_fee' => 'Biaya BBM', 'toll_fee' => 'Biaya tol dan parkir', 'additional_fee' => 'Biaya lain'] as $field => $label)
        @if ($return->$field > 0)<tr><td>{{ $label }}</td><td class="right">{{ $rupiah($return->$field) }}</td></tr>@endif
      @endforeach
    @endif
    <tr class="total"><td>Total tagihan</td><td class="right">{{ $rupiah($summary['total']) }}</td></tr>
  </tbody>
</table>

<h2>Pembayaran diterima</h2>
<table>
  <thead><tr><th>Tanggal</th><th>Kode</th><th>Jenis</th><th class="right">Jumlah</th></tr></thead>
  <tbody>
    @forelse ($verified as $payment)
      <tr>
        <td>{{ $payment->payment_date->format('d/m/Y H:i') }}</td>
        <td>{{ $payment->payment_code }}</td>
        <td>{{ $payment->payment_type->label() }} ({{ $payment->payment_method->label() }})</td>
        <td class="right">{{ $payment->payment_type === \App\Enums\PaymentType::Refund ? '-' : '' }}{{ $rupiah($payment->amount) }}</td>
      </tr>
    @empty
      <tr><td colspan="4" class="muted">Belum ada pembayaran terverifikasi.</td></tr>
    @endforelse
    <tr class="total"><td colspan="3">Total diterima</td><td class="right">{{ $rupiah($summary['net']) }}</td></tr>
    @if ($open || $summary['remaining'] > 0)
      <tr class="total"><td colspan="3">Sisa tagihan</td><td class="right">{{ $summary['remaining'] > 0 ? $rupiah($summary['remaining']) : 'Lunas' }}</td></tr>
    @endif
  </tbody>
</table>

@if ($open && $summary["remaining"] > 0 && \App\Services\PaymentService::bankAccounts())
  <h2>Cara bayar</h2>
  <div style="white-space:pre-line">{{ \App\Services\PaymentService::bankAccounts() }}</div>
  <div class="small muted">Setelah transfer, unggah bukti di halaman pembayaran atau kirim lewat WhatsApp.</div>
@endif

<p class="small muted" style="margin-top:18px">Dokumen ini dibuat otomatis oleh sistem {{ $site['name'] }} pada {{ now()->format('d/m/Y H:i') }}.</p>
@endsection
