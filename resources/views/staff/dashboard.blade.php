<x-layouts.panel title="Dashboard Staf">
  <div class="page">
    <header class="page-head">
      <div><h1>Jadwal Hari Ini</h1><p>{{ now()->locale('id')->translatedFormat('l, d F Y H:i') }}</p></div>
    </header>

    @foreach ($groups as $title => $bookings)
      <div class="panel">
        <div class="panel-head"><h2>{{ $title }} ({{ $bookings->count() }})</h2></div>
        <ul class="plain">
          @forelse ($bookings as $booking)
            <li class="agenda">
              <span><b>{{ $booking->car->name }}</b> <span class="plate">{{ $booking->car->license_plate }}</span><br>
                {{ $booking->customer->name }} &middot; {{ $booking->start_at->format('d/m H:i') }} - {{ $booking->end_at->format('d/m H:i') }}</span>
              <a class="btn small" href="{{ route('admin.bookings.show', $booking) }}#operasional">Buka</a>
            </li>
          @empty
            <li class="muted">Tidak ada.</li>
          @endforelse
        </ul>
      </div>
    @endforeach
  </div>
</x-layouts.panel>
