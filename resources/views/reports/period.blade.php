<div class="period">
  @foreach (\App\Support\Period::presets() as $label => $range)
    <a class="btn small {{ $range['dari'] === $period->from->format('Y-m-d') && $range['sampai'] === $period->to->format('Y-m-d') ? '' : 'ghost' }}" href="{{ $action.'?'.http_build_query($range) }}">{{ $label }}</a>
  @endforeach
  <form method="GET" action="{{ $action }}">
    <input type="date" name="dari" value="{{ $period->from->format('Y-m-d') }}" aria-label="Dari tanggal">
    <span>s.d.</span>
    <input type="date" name="sampai" value="{{ $period->to->format('Y-m-d') }}" aria-label="Sampai tanggal">
    <button class="btn small dark">Terapkan</button>
  </form>
</div>
