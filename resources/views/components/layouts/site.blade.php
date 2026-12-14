@props(['site', 'title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title ? $title.' - ' : '' }}{{ $site['name'] }} - Rental Mobil</title>
  <meta name="description" content="Rental mobil lepas kunci dan dengan sopir. Ajukan pemesanan tanpa membuat akun.">
  <script>document.documentElement.classList.add('js')</script>
  <link rel="stylesheet" href="{{ asset('css/arya.css') }}">
</head>
<body>
  <div class="topbar">
    <div class="wrap">
      <span><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
          <path
            d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0" />
          <circle cx="12" cy="10" r="3" />
        </svg> {{ $site['short_address'] }}</span>
      <span><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M13 2a9 9 0 0 1 9 9" />
          <path d="M13 6a5 5 0 0 1 5 5" />
          <path
            d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384" />
        </svg> {{ $site['phone'] }} (RENTAL)</span>
      <span><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M13 2a9 9 0 0 1 9 9" />
          <path d="M13 6a5 5 0 0 1 5 5" />
          <path
            d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384" />
        </svg> {{ $site['emergency'] }} (DARURAT)</span>
      <div class="social"><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
          <path
            d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719" />
        </svg><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
          <path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7" />
          <rect x="2" y="4" width="20" height="16" rx="2" />
        </svg><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
          <path d="m21 21-4.34-4.34" />
          <circle cx="11" cy="11" r="8" />
        </svg></div>
    </div>
  </div>

  <header id="header">
    <div class="wrap">
      <a class="logo" href="{{ route('home') }}" aria-label="Arya Rental"><img src="{{ asset('images/logo-arya-rental.svg') }}" width="40"
          height="35" alt=""><span><b>ARYA</b><b>RENTAL</b></span></a>
      <nav class="menu" id="menu" aria-label="Menu utama">
        <a href="{{ route('home') }}#beranda" @class(['active' => request()->routeIs('home')])>Beranda</a>
        <a href="{{ route('home') }}#tentang">Tentang</a>
        <a href="{{ route('fleet') }}" @class(['active' => request()->routeIs('fleet*')])>Armada</a>
        <a href="{{ route('home') }}#layanan">Layanan</a>
        <a href="{{ route('booking.status') }}" @class(['active' => request()->routeIs('booking.status')])>Cek Pemesanan</a>
        <a href="#kontak">Kontak</a>
      </nav>
      <a class="btn quote-btn" href="{{ route('home') }}#cari">Tanya Harga</a>
      <button class="burger" id="burger" type="button" aria-label="Buka menu" aria-expanded="false"><svg class="i"
          viewBox="0 0 24 24" aria-hidden="true">
          <path d="M4 5h16" />
          <path d="M4 12h16" />
          <path d="M4 19h16" />
        </svg></button>
    </div>
  </header>

  <main>
    {{ $slot }}
  </main>

  <footer id="kontak">
    <div class="wrap foot">
      <div><a class="logo" href="{{ route('home') }}" aria-label="Arya Rental"><img src="{{ asset('images/logo-arya-rental.svg') }}" width="40"
          height="35" alt="">
            <path d="M20 0h16l20 52H42L28 14 14 52H0Z" fill="#111" />
            <path d="M15 36h30l5 10H11Z" fill="#ff4e01" />
          </svg><span><b>ARYA</b><b>RENTAL</b></span></a>
        <ul class="contact">
          <li><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
              <path
                d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0" />
              <circle cx="12" cy="10" r="3" />
            </svg> {{ $site['short_address'] }}</li>
          <li><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M13 2a9 9 0 0 1 9 9" />
              <path d="M13 6a5 5 0 0 1 5 5" />
              <path
                d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384" />
            </svg> {{ $site['phone'] }} (RENTAL)</li>
          <li><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M13 2a9 9 0 0 1 9 9" />
              <path d="M13 6a5 5 0 0 1 5 5" />
              <path
                d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384" />
            </svg> {{ $site['emergency'] }} (DARURAT)</li>
          <li><svg class="i" viewBox="0 0 24 24" aria-hidden="true">
              <path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7" />
              <rect x="2" y="4" width="20" height="16" rx="2" />
            </svg> {{ $site['email'] }}</li>
        </ul>
      </div>
      <div>
        <h4>Layanan</h4>
        <ul>
          <li><a href="{{ route('home') }}#layanan">Lepas Kunci</a></li>
          <li><a href="{{ route('home') }}#layanan">Dengan Sopir</a></li>
          <li><a href="{{ route('home') }}#layanan">Holder Ponsel</a></li>
          <li><a href="{{ route('home') }}#layanan">Bantuan Darurat</a></li>
          <li><a href="{{ route('home') }}#layanan">Kursi Anak</a></li>
        </ul>
      </div>
      <div>
        <h4>Jelajahi</h4>
        <ul>
          <li><a href="{{ route('home') }}">Beranda</a></li>
          <li><a href="{{ route('fleet') }}">Armada</a></li>
                    <li><a href="{{ route('booking.status') }}">Cek Pemesanan</a></li>
          <li><a href="{{ route('home') }}#tentang">Tentang</a></li>
          <li><a href="{{ route('home') }}#layanan">Layanan</a></li>
        </ul>
      </div>
    </div>
    <div class="wrap copy">&copy;{{ now()->year }} {{ $site['name'] }}</div>
  </footer>

  <script src="{{ asset('js/arya.js') }}" defer></script>
  <script src="{{ asset('js/shrink.js') }}" defer></script>
</body>
</html>
