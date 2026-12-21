@props(['title'])
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} - Arya Rental</title>
  <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
  <link rel="stylesheet" href="{{ asset('css/panel.css') }}">
</head>
<body>
  <div class="shell">
    <aside class="side" id="side">
      <div class="side-head">
        <a class="brand" href="{{ route('dashboard') }}">
          <img src="{{ asset('images/logo-arya-rental.svg') }}" width="34" height="30" alt="">
          <span><b>ARYA</b><b>RENTAL</b></span>
        </a>
        <button type="button" class="burger" id="burger" aria-label="Buka menu" aria-expanded="false">&#9776;</button>
      </div>

      <nav class="nav" aria-label="Menu dashboard">
        @hasanyrole('admin|staff')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.dashboard', 'staff.dashboard')]) href="{{ route('dashboard') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg> Dashboard</a>
        @can('bookings.view')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.bookings.*')]) href="{{ route('admin.bookings.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg> Pemesanan
          @if ($waiting = \App\Models\Booking::where('booking_status', \App\Enums\BookingStatus::Pending)->count())
            <small class="badge">{{ $waiting }}</small>
          @endif
        </a>
        @endcan
        @can('cars.manage')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.cars.*')]) href="{{ route('admin.cars.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 17h2v-4l-2-1-3-5H7l-3 5-2 1v4h2"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/><path d="M9 17h6"/></svg> Mobil</a>
        <a @class(['nav-link', 'active' => request()->routeIs('admin.categories.*')]) href="{{ route('admin.categories.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2H4a2 2 0 0 0-2 2v8l10 10 10-10z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg> Kategori</a>
        <a @class(['nav-link', 'active' => request()->routeIs('admin.prices.*')]) href="{{ route('admin.prices.edit') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="12" cy="12" r="3"/></svg> Harga Sewa</a>
        @endcan
        @can('bookings.view')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.rentals.*')]) href="{{ route('admin.rentals.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l3 3M14 9l2 2"/></svg> Serah Terima
          @if ($overdue = \App\Models\Booking::where('booking_status', \App\Enums\BookingStatus::Approved)->where('end_at', '<', now())->whereHas('handover')->whereDoesntHave('rentalReturn')->count())
            <small class="badge" title="Terlambat kembali">{{ $overdue }}</small>
          @endif
        </a>
        @endcan
        @can('bookings.view')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.schedule')]) href="{{ route('admin.schedule') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h18v18H3zM3 9h18M9 9v12"/></svg> Jadwal</a>
        @endcan
        @can('customers.view')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.customers.*')]) href="{{ route('admin.customers.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/></svg> Pelanggan</a>
        @endcan
        @can('payments.verify')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.payments.*')]) href="{{ route('admin.payments.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg> Pembayaran
          @if ($unchecked = \App\Models\Payment::where('payment_status', \App\Enums\PaymentStatus::Pending)->count())
            <small class="badge">{{ $unchecked }}</small>
          @endif
        </a>
        @endcan
        @canany(['expenses.record', 'expenses.manage'])
        <a @class(['nav-link', 'active' => request()->routeIs('admin.expenses.*')]) href="{{ route('admin.expenses.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 2h16v20l-3-2-2.5 2-2.5-2-2.5 2L7 20l-3 2zM8 8h8M8 12h8"/></svg> Pengeluaran</a>
        @endcanany
        @can('reports.view')
        <a @class(['nav-link', 'active' => request()->routeIs('reports')]) href="{{ route('reports') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18M8 17v-5M13 17V7M18 17v-8"/></svg> Laporan</a>
        @endcan
        @can('users.manage')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.users.*')]) href="{{ route('admin.users.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M16 3a4 4 0 0 1 0 8M22 21v-2a5 5 0 0 0-3-4.6"/></svg> Pengguna</a>
        @endcan
        @can('settings.manage')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.promos.*')]) href="{{ route('admin.promos.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2H4a2 2 0 0 0-2 2v8l10 10 10-10z"/><path d="m9 9 6 6M9.5 9.5h.01M14.5 14.5h.01"/></svg> Promo</a>
        <a @class(['nav-link', 'active' => request()->routeIs('admin.testimonials.*')]) href="{{ route('admin.testimonials.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg> Testimoni</a>
        @endcan
        @can('settings.manage')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.terms.*')]) href="{{ route('admin.terms.edit') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M9 13l2 2 4-4"/></svg> Ketentuan</a>
        <a @class(['nav-link', 'active' => request()->routeIs('admin.faqs.*')]) href="{{ route('admin.faqs.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/></svg> FAQ</a>
        @endcan
        @can('activity-logs.view')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.activity.*')]) href="{{ route('admin.activity.index') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h5"/></svg> Log Aktivitas</a>
        @endcan
        @can('settings.manage')
        <a @class(['nav-link', 'active' => request()->routeIs('admin.settings.*')]) href="{{ route('admin.settings.edit') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h8M16 18h4"/><circle cx="16" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="14" cy="18" r="2"/></svg> Pengaturan</a>
        @endcan
        @elserole('driver')
        <a @class(['nav-link', 'active' => request()->routeIs('driver.dashboard')]) href="{{ route('driver.dashboard') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 17h2v-4l-2-1-3-5H7l-3 5-2 1v4h2"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/><path d="M9 17h6"/></svg> Tugas Saya</a>
        <a @class(['nav-link', 'active' => request()->routeIs('driver.history')]) href="{{ route('driver.history') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> Riwayat</a>
        @elserole('owner')
        <a @class(['nav-link', 'active' => request()->routeIs('owner.dashboard')]) href="{{ route('owner.dashboard') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg> Dashboard</a>
        <a @class(['nav-link', 'active' => request()->routeIs('reports')]) href="{{ route('reports') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18M8 17v-5M13 17V7M18 17v-8"/></svg> Laporan</a>
        @else
        <a class="nav-link active" href="{{ route('dashboard') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg> Dashboard</a>
        @endhasanyrole

        <div class="side-foot">
          <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener">Lihat website &#8599;</a>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg> Keluar</button>
          </form>
        </div>
      </nav>
    </aside>

    <div class="content">
      <div class="topbar">
        @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
        <a class="bell" href="{{ route('notifications.index') }}" aria-label="Pemberitahuan{{ $unread ? ', '.$unread.' belum dibaca' : '' }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg> Pemberitahuan @if ($unread)<b>{{ $unread }}</b>@endif</a>
      </div>
      @if (session('status'))
        <p class="alert ok" role="status">{{ session('status') }}</p>
      @endif
      @if ($errors->any())
        <div class="alert err" role="alert">
          @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
          @endforeach
        </div>
      @endif

      {{ $slot }}
    </div>
  </div>
  <script src="{{ asset('js/panel.js') }}" defer></script>
  <script src="{{ asset('js/shrink.js') }}" defer></script>
</body>
</html>
