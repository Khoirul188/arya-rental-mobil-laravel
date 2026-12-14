<x-layouts.panel title="Jadwal">
  <div class="page wide">
    <header class="page-head">
      <div><h1>Jadwal</h1><p>{{ $from->format('d/m/Y') }} sampai {{ $days->last()->format('d/m/Y') }}. Pemesanan yang disetujui dan selesai.</p></div>
      <form class="schedule-nav" method="GET">
        <a class="btn small ghost" href="{{ route('admin.schedule', ['mulai' => $from->copy()->subDays(14)->format('Y-m-d')]) }}">&larr;</a>
        <input type="date" name="mulai" value="{{ $from->format('Y-m-d') }}" data-autosubmit aria-label="Tanggal awal">
        <a class="btn small ghost" href="{{ route('admin.schedule', ['mulai' => $from->copy()->addDays(14)->format('Y-m-d')]) }}">&rarr;</a>
      </form>
    </header>

    @foreach ($groups as $title => $rows)
      <div class="panel">
        <div class="panel-head"><h2>{{ $title }}</h2></div>
        <div class="grid-wrap">
          <table class="grid">
            <thead><tr><th>{{ $title }}</th>
              @foreach ($days as $day)<th @class(['today' => $day->isToday()])>{{ $day->locale('id')->translatedFormat('D') }}<br>{{ $day->format('d/m') }}</th>@endforeach
            </tr></thead>
            <tbody>
              @forelse ($rows as $row)
                <tr>
                  <th scope="row">{{ $row['name'] }}@if ($row['note'])<br><small class="muted">{{ $row['note'] }}</small>@endif</th>
                  @foreach ($row['cells'] as $bookings)
                    <td>
                      @foreach ($bookings as $booking)
                        <a @class(['slot', 'done' => $booking->booking_status === \App\Enums\BookingStatus::Completed])
                           href="{{ route('admin.bookings.show', $booking) }}"
                           title="{{ $booking->booking_code }}, {{ $booking->customer->name }}, {{ $booking->start_at->format('d/m H:i') }} - {{ $booking->end_at->format('d/m H:i') }}">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before($booking->customer->name.' ', ' '), 7, '') }}</a>
                      @endforeach
                    </td>
                  @endforeach
                </tr>
              @empty
                <tr><th scope="row" colspan="{{ $days->count() + 1 }}" class="muted">Belum ada data.</th></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    @endforeach
  </div>
</x-layouts.panel>
