<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lupa Password - Arya Rental</title>
  <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
  <link rel="stylesheet" href="{{ asset('css/panel.css') }}">
</head>
<body class="login">
  <form method="POST" action="{{ route('password.email') }}" class="panel login-box">
    @csrf
    <a class="brand dark" href="{{ route('home') }}">
      <img src="{{ asset('images/logo-arya-rental.svg') }}" width="42" height="36" alt="">
      <span><b>ARYA</b><b>RENTAL</b></span>
    </a>
    <h1>Lupa Password</h1>
    <p class="muted">Masukkan email akun Anda. Kami kirim tautan untuk membuat password baru.</p>

    @if (session('status'))
      <p class="alert ok" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
      <p class="alert err" role="alert">{{ $errors->first() }}</p>
    @endif

    <label>Email<input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
    <button type="submit" class="btn">Kirim Tautan Reset</button>
    <a class="forgot" href="{{ route('login') }}">&larr; Kembali ke halaman masuk</a>
  </form>
</body>
</html>
