<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Password Baru - Arya Rental</title>
  <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
  <link rel="stylesheet" href="{{ asset('css/panel.css') }}">
</head>
<body class="login">
  <form method="POST" action="{{ route('password.update') }}" class="panel login-box">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <a class="brand dark" href="{{ route('home') }}">
      <img src="{{ asset('images/logo-arya-rental.svg') }}" width="42" height="36" alt="">
      <span><b>ARYA</b><b>RENTAL</b></span>
    </a>
    <h1>Buat Password Baru</h1>

    @if ($errors->any())
      <p class="alert err" role="alert">{{ $errors->first() }}</p>
    @endif

    <label>Email<input name="email" type="email" value="{{ old('email', $request->query('email')) }}" autocomplete="username" required readonly></label>
    <label>Password baru<input name="password" type="password" minlength="8" autocomplete="new-password" required autofocus></label>
    <label>Ulangi password baru<input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></label>
    <button type="submit" class="btn">Simpan Password</button>
    <a class="forgot" href="{{ route('password.request') }}">Tautan kedaluwarsa? Minta yang baru</a>
  </form>
  <script src="{{ asset('js/password-toggle.js') }}" defer></script>
</body>
</html>
