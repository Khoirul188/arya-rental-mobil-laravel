@php
  $history = $booking->driverAssignments->sortByDesc('id');
  $current = $history->first(fn ($a) => ! in_array($a->task_status->value, ['rejected', 'cancelled'], true));
  $assignable = $approved && ! $booking->rentalReturn;
@endphp
<section class="panel" id="sopir">
  <div class="panel-head">
    <h2>Sopir</h2>
    <span class="muted">{{ $current?->task_status->label() ?? 'Belum ada sopir' }}</span>
  </div>

  @if ($current)
    <dl class="money">
      <dt>Nama</dt><dd>{{ $current->driver->name }}</dd>
      <dt>WhatsApp</dt><dd>
        @if ($current->driver->phone)
          <a class="link" target="_blank" rel="noopener" href="https://wa.me/{{ \App\Support\Phone::international($current->driver->phone) }}?text={{ rawurlencode('Halo '.$current->driver->name.', ada tugas '.$booking->booking_code.' pada '.$booking->start_at->format('d/m/Y H:i').'. Cek di: '.route('driver.dashboard')) }}">{{ $current->driver->phone }}</a>
        @else - @endif
      </dd>
    </dl>
  @endif

  @if ($history->isNotEmpty())
    <ul class="plain pay-list">
      @foreach ($history as $item)
        <li><div>{{ $item->driver->name }}: <b>{{ $item->task_status->label() }}</b>
          <span class="muted">&middot; ditugaskan {{ $item->assigned_at->format('d/m/Y H:i') }}</span>
          @if ($item->notes)<div class="muted">{{ $item->notes }}</div>@endif</div></li>
      @endforeach
    </ul>
  @endif

  @can('drivers.manage')
    @if ($assignable)
      @php $drivers = \App\Services\DriverService::available($booking)->reject(fn ($d) => $d->id === $current?->driver_id); @endphp
      @if ($drivers->isEmpty())
        <p class="muted record">Tidak ada {{ $current ? 'sopir pengganti' : 'sopir' }} yang tersedia pada jadwal ini.</p>
      @else
        <form class="form record" method="POST" action="{{ route('admin.bookings.driver', $booking) }}">
          @csrf
          <label>{{ $current ? 'Ganti sopir' : 'Tugaskan sopir' }}
            <select name="driver_id" required>
              <option value="">Pilih sopir</option>
              @foreach ($drivers as $driver)<option value="{{ $driver->id }}">{{ $driver->name }}</option>@endforeach
            </select></label>
          <label>Catatan untuk sopir (opsional)<input type="text" name="notes" maxlength="500"></label>
          <div class="full"><button class="btn">Simpan Penugasan</button></div>
        </form>
      @endif
    @endif
  @endcan
</section>
