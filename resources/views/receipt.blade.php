@php
  $rupiah = fn ($value) => 'Rp'.number_format($value, 0, ',', '.');
  $verified = $booking->payments->where('payment_status', \App\Enums\PaymentStatus::Verified)->sortBy('id');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Kuitansi {{ $booking->booking_code }}</title>
  <style>
    body{margin:0;padding:24px 16px;font:14px/1.6 system-ui,sans-serif;color:#222}
    main{max-width:640px;margin:0 auto}
    h1{font-size:1.25rem;margin:0;color:#ff4e01}
    .brand{display:flex;align-items:center;gap:14px}
    .brand img{flex:none}
    table{width:100%;border-collapse:collapse;margin:16px 0}
    th,td{text-align:left;padding:8px 0;border-bottom:1px solid #ddd;vertical-align:top}
    td:last-child,th:last-child{text-align:right}
    button{background:#ff4e01;color:#fff;border:0;border-radius:5px;padding:10px 22px;font:inherit;cursor:pointer}
    @media print{button{display:none}body{padding:0}}
  </style>
</head>
<body>
  <main>
    <div class="brand">
      <img src="{{ asset('images/logo-arya-rental.svg') }}" width="64" height="56" alt="Logo {{ $site['name'] ?? 'Arya Rental' }}">
      <div>
        <h1>{{ $site['name'] ?? 'Arya Rental' }}</h1>
        <div>{{ $site['address'] ?? '' }}</div>
      </div>
    </div>
    <h2>Kuitansi {{ $booking->booking_code }}</h2>
    <p>Diterima dari <b>{{ $booking->customer->name }}</b><br>
      Sewa {{ $booking->car->name }} ({{ $booking->rental_type->label() }}), {{ $booking->start_at->format('d/m/Y H:i') }} sampai {{ $booking->end_at->format('d/m/Y H:i') }}<br>
      Status pemesanan: {{ $booking->booking_status->label() }}</p>
    <table>
      <thead><tr><th>Pembayaran</th><th>Jumlah</th></tr></thead>
      <tbody>
        @foreach ($verified as $payment)
          <tr>
            <td>{{ $payment->payment_type->label() }} &middot; {{ $payment->payment_method->label() }}<br><small>{{ $payment->payment_code }}, {{ $payment->payment_date->format('d/m/Y H:i') }}</small></td>
            <td>{{ $payment->payment_type === \App\Enums\PaymentType::Refund ? '-' : '' }}{{ $rupiah($payment->amount) }}</td>
          </tr>
        @endforeach
        <tr><td>Total sewa</td><td>{{ $rupiah($summary['rent']) }}</td></tr>
        @if ($summary['fees'] > 0)
          @foreach (['late_fee' => 'Denda terlambat', 'damage_fee' => 'Biaya kerusakan', 'outstation_fee' => 'Biaya luar kota', 'fuel_fee' => 'Biaya BBM', 'toll_fee' => 'Biaya tol dan parkir', 'additional_fee' => 'Biaya lain'] as $field => $label)
            @if ($booking->rentalReturn->$field > 0)
              <tr><td>{{ $label }}</td><td>{{ $rupiah($booking->rentalReturn->$field) }}</td></tr>
            @endif
          @endforeach
        @endif
        <tr><td><b>Total diterima</b></td><td><b>{{ $rupiah($summary['net']) }}</b></td></tr>
        @if ($booking->booking_status === \App\Enums\BookingStatus::Approved)
          <tr><td>Sisa tagihan</td><td>{{ $summary['remaining'] > 0 ? $rupiah($summary['remaining']) : 'Lunas' }}</td></tr>
        @endif
      </tbody>
    </table>
    <p>Dicetak {{ now()->format('d/m/Y H:i') }}</p>
    <button type="button" onclick="window.print()">Cetak / simpan PDF</button>
  </main>
</body>
</html>
