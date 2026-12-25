<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - Arya Rental</title>
  <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
  <link rel="stylesheet" href="{{ asset('css/panel.css') }}">
</head>
<body class="login">
  <form method="POST" action="{{ route('login') }}" class="panel login-box">
    @csrf
    <a class="brand dark" href="{{ route('home') }}">
      <img src="{{ asset('images/logo-arya-rental.svg') }}" width="42" height="36" alt="">
      <span><b>ARYA</b><b>RENTAL</b></span>
    </a>
    <h1>Masuk Dashboard</h1>

    @if (session('status'))
      <p class="alert ok" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
      <p class="alert err" role="alert">{{ $errors->first() }}</p>
    @endif

    <label>Email<input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
    <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
    <label class="check"><input type="checkbox" name="remember"> Ingat saya</label>
    @if (Route::has('password.request'))
      <a class="forgot" href="{{ route('password.request') }}">Lupa password?</a>
    @endif
    <button type="submit" class="btn">Masuk</button>
  </form>
  <script src="{{ asset('js/password-toggle.js') }}" defer></script>
</body>
</html>
