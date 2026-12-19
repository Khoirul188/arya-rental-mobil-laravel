<x-layouts.panel :title="$history ? 'Riwayat Tugas' : 'Tugas Saya'">
  <div class="page tasks">
    <header class="page-head">
      <div><h1>{{ $history ? 'Riwayat Tugas' : 'Tugas Saya' }}</h1><p>{{ auth()->user()->name }}</p></div>
    </header>

    @forelse ($tasks as $task)
      @php
        $booking = $task->booking;
        $status = $task->task_status;
        $open = ! $history && $booking->booking_status === \App\Enums\BookingStatus::Approved;
      @endphp
      <article class="panel">
        <div class="panel-head">
          <h2>{{ $booking->start_at->format('d/m/Y H:i') }}</h2>
          <span class="chip {{ $history ? '' : 'on' }}">{{ $status->label() }}</span>
        </div>
        <dl>
          <dt>Kode</dt><dd>{{ $booking->booking_code }}</dd>
          <dt>Mobil</dt><dd>{{ $booking->car->name }} <span class="plate">{{ $booking->car->license_plate }}</span></dd>
          <dt>Selesai</dt><dd>{{ $booking->end_at->format('d/m/Y H:i') }}</dd>
          @if ($open)
            <dt>Jemput</dt><dd>{{ $booking->pickup_location }}</dd>
            <dt>Tujuan</dt><dd>{{ $booking->return_location }}</dd>
            <dt>Pelanggan</dt><dd>{{ $booking->customer->name }}</dd>
          @endif
          @if ($task->notes)<dt>Catatan</dt><dd>{{ $task->notes }}</dd>@endif
        </dl>

        @if ($open)
          <div class="task-actions">
            <a class="btn dark" href="tel:{{ $booking->customer->phone }}">Telepon</a>
            <a class="btn dark" target="_blank" rel="noopener" href="https://wa.me/{{ \App\Support\Phone::international($booking->customer->phone) }}">WhatsApp</a>

            @if ($status === \App\Enums\AssignmentStatus::Assigned)
              <form method="POST" action="{{ route('driver.tasks.accept', $task) }}">@csrf<button class="btn">Terima Tugas</button></form>
              <form class="reject" method="POST" action="{{ route('driver.tasks.reject', $task) }}">
                @csrf
                <input type="text" name="reason" maxlength="300" placeholder="Alasan menolak" aria-label="Alasan menolak" required>
                <button class="btn ghost">Tolak</button>
              </form>
            @elseif ($status === \App\Enums\AssignmentStatus::Accepted)
              @if ($booking->handover)
                <form method="POST" action="{{ route('driver.tasks.start', $task) }}">@csrf<button class="btn">Mulai Perjalanan</button></form>
              @else
                <p class="muted">Tombol mulai muncul setelah mobil diserahterimakan.</p>
              @endif
            @elseif ($status === \App\Enums\AssignmentStatus::OnTrip)
              <form method="POST" action="{{ route('driver.tasks.finish', $task) }}" data-confirm="Selesaikan perjalanan ini?">@csrf<button class="btn">Selesaikan Perjalanan</button></form>
            @endif
          </div>
        @endif
      </article>
    @empty
      <div class="panel"><p class="muted">{{ $history ? 'Belum ada riwayat.' : 'Belum ada tugas.' }}</p></div>
    @endforelse
  </div>
</x-layouts.panel>
