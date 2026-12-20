@php
  $items = $car->maintenances()->orderByDesc('start_at')->orderByDesc('id')->get();
  $rupiah = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
@endphp
<section class="panel" id="perawatan">
  <div class="panel-head">
    <h2>Riwayat Perawatan</h2>
    <span class="muted">Total biaya selesai {{ $rupiah($items->where('status', 'completed')->sum('cost')) }}</span>
  </div>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Jenis</th><th>Waktu</th><th>Biaya</th><th>Status</th><th><span class="sr">Aksi</span></th></tr></thead>
      <tbody>
        @forelse ($items as $item)
          <tr>
            <td data-label="Jenis"><span><b>{{ $item->maintenance_type }}</b>@if ($item->description)<br><small class="muted">{{ $item->description }}</small>@endif</span></td>
            <td data-label="Waktu"><span>{{ $item->start_at->format('d/m/Y H:i') }}<br><small class="muted">{{ $item->end_at ? 's.d. '.$item->end_at->format('d/m/Y H:i') : 'belum ditentukan' }}</small></span></td>
            <td data-label="Biaya">{{ $item->status === 'completed' ? $rupiah($item->cost) : '-' }}</td>
            <td data-label="Status">{{ $item->statusLabel() }}</td>
            <td class="actions">
              @if ($item->isOpen())
                <details>
                <summary class="link">Selesaikan</summary>
                <form class="form record" method="POST" action="{{ route('admin.cars.maintenance.finish', [$car, $item]) }}" data-confirm="Selesaikan perawatan ini? Biayanya otomatis masuk Pengeluaran.">
                  @csrf
                  <label>Selesai<input type="datetime-local" name="end_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></label>
                  <label>Biaya (Rp)<input type="number" name="cost" min="0" value="0" required></label>
                  <label>Kategori
                    <select name="category">
                      <option value="service">Servis rutin</option>
                      <option value="repair">Perbaikan</option>
                    </select></label>
                  <div class="full"><button class="btn small">Simpan Selesai</button></div>
                </form>
                </details>
                <form method="POST" action="{{ route('admin.cars.maintenance.cancel', [$car, $item]) }}" data-confirm="Batalkan perawatan ini?">
                  @csrf
                  <button class="link danger">Batalkan</button>
                </form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="empty">Belum ada catatan perawatan.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <form class="form record" method="POST" action="{{ route('admin.cars.maintenance.store', $car) }}">
    @csrf
    <p class="full"><b>Catat perawatan baru</b></p>
    <label>Jenis
      <input name="maintenance_type" list="jenis-perawatan" value="{{ old('maintenance_type') }}" maxlength="100" required>
      <datalist id="jenis-perawatan">@foreach (\App\Services\MaintenanceService::TYPES as $type)<option value="{{ $type }}">@endforeach</datalist>
    </label>
    <label>Status
      <select name="status">
        <option value="scheduled" @selected(old('status') === 'scheduled')>Dijadwalkan</option>
        <option value="in_progress" @selected(old('status') === 'in_progress')>Sedang dikerjakan</option>
      </select></label>
    <label>Mulai<input type="datetime-local" name="start_at" value="{{ old('start_at', now()->format('Y-m-d\TH:i')) }}" required></label>
    <label>Perkiraan selesai (boleh kosong)<input type="datetime-local" name="end_at" value="{{ old('end_at') }}"></label>
    <label class="full">Keterangan<input name="description" value="{{ old('description') }}" maxlength="1000"></label>
    <p class="full muted">Selama perawatan terbuka, mobil tidak muncul untuk dipesan pada rentang itu. Ditolak jika bentrok dengan pemesanan yang sudah disetujui. Biaya diisi saat perawatan diselesaikan.</p>
    <div class="full"><button class="btn">Simpan Perawatan</button></div>
  </form>
</section>
