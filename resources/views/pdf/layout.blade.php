<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>@yield('title')</title>
<style>
  @page { margin: 28px 32px; }
  body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #222; line-height: 1.45; }
  h1 { font-size: 18px; margin: 0; color: #ff4e01; }
  h2 { font-size: 13px; margin: 16px 0 6px; }
  .muted { color: #777; }
  .right { text-align: right; }
  table { width: 100%; border-collapse: collapse; }
  th { text-align: left; background: #f3f3f3; padding: 5px 6px; border-bottom: 1px solid #ccc; font-size: 10px; }
  td { padding: 5px 6px; border-bottom: 1px solid #e5e5e5; vertical-align: top; }
  .head td { border: 0; padding: 0; }
  .badge { display: inline-block; padding: 2px 8px; border: 1px solid #ff4e01; color: #ff4e01; font-weight: bold; font-size: 10px; }
  .ok { border-color: #1a8a3a; color: #1a8a3a; }
  .total td { font-weight: bold; border-top: 1px solid #999; }
  .small { font-size: 9px; }
</style>
</head>
<body>
@yield('content')
</body>
</html>
