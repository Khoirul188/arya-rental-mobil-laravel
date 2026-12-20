<x-layouts.panel title="Log Aktivitas">
  <div class="page wide">
    <header class="page-head">
      <div><h1>Log Aktivitas</h1><p>Riwayat tindakan penting di dashboard. Hanya bisa dibaca, tidak bisa diubah atau dihapus.</p></div>
    </header>

    <div class="panel">
      <form class="filters" method="GET" action="{{ route('admin.activity.index') }}">
        <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari keterangan, mis. kode pemesanan" aria-label="Cari">
        <select name="type" aria-label="Jenis">
          <option value="">Semua jenis</option>
          @foreach (\App\Support\Activity::GROUPS as $key => $label)
            <option value="{{ $key }}" @selected(($filter['type'] ?? null) === $key)>{{ $label }}</option>
          @endforeach
        </select>
        <select name="user" aria-label="Pengguna">
          <option value="">Semua pengguna</option>
          @foreach ($users as $user)
            <option value="{{ $user->id }}" @selected((int) ($filter['user'] ?? 0) === $user->id)>{{ $user->name }}</option>
          @endforeach
        </select>
        <input type="date" name="from" value="{{ $filter['from'] ?? '' }}" aria-label="Dari tanggal">
        <input type="date" name="to" value="{{ $filter['to'] ?? '' }}" aria-label="Sampai tanggal">
        <button class="btn small">Terapkan</button>
        @if ($filter)<a class="btn small ghost" href="{{ route('admin.activity.index') }}">Reset</a>@endif
      </form>

      <div class="table-wrap">
        <table>
          <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>IP</th></tr></thead>
          <tbody>
            @forelse ($logs as $log)
              <tr>
                <td data-label="Waktu">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                <td data-label="Pengguna">{{ $log->user?->name ?? 'Pelanggan / sistem' }}</td>
                <td data-label="Aktivitas"><span>
                  <small class="muted">{{ \App\Support\Activity::GROUPS[strstr($log->action, '.', true)] ?? $log->action }}</small><br>
                  {{ $log->description }}
                  @if ($log->subject_type === (new \App\Models\Booking)->getMorphClass() && isset($bookings[$log->subject_id]) && auth()->user()->can('bookings.view'))
                    <a class="link" href="{{ route('admin.bookings.show', $log->subject_id) }}">Buka</a>
                  @endif
                </span></td>
                <td data-label="IP"><small class="muted">{{ $log->ip_address ?? '-' }}</small></td>
              </tr>
            @empty
              <tr><td colspan="4" class="empty">Belum ada aktivitas yang cocok.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $logs->links('admin.pagination') }}
    </div>
  </div>
</x-layouts.panel>
