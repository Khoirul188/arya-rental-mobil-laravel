<x-layouts.panel title="Pelanggan">
  <div class="page">
    <header class="page-head">
      <div><h1>Pelanggan</h1><p>Dikenali dari nomor WhatsApp. Klik untuk melihat riwayat sewa.</p></div>
    </header>

    <div class="panel">
      <form class="filters" method="GET" action="{{ route('admin.customers.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama atau nomor WhatsApp" aria-label="Cari">
        <button class="btn small">Cari</button>
      </form>

      <div class="table-wrap">
        <table>
          <thead><tr><th>Pelanggan</th><th>Alamat</th><th>Pemesanan</th><th>Sewa terakhir</th><th><span class="sr">Aksi</span></th></tr></thead>
          <tbody>
            @forelse ($customers as $customer)
              @php $stat = $stats->get($customer->phone); @endphp
              <tr>
                <td data-label="Pelanggan"><span><b>{{ $customer->name }}</b><br><small class="muted">{{ $customer->phone }}</small></span></td>
                <td data-label="Alamat">{{ \Illuminate\Support\Str::limit($customer->address, 50) }}</td>
                <td data-label="Pemesanan">{{ $stat->total ?? 0 }} <small class="muted">({{ $stat->completed ?? 0 }} selesai)</small></td>
                <td data-label="Sewa terakhir">{{ $stat?->last_at ? \Illuminate\Support\Carbon::parse($stat->last_at)->format('d/m/Y') : '-' }}</td>
                <td class="actions"><a class="btn small" href="{{ route('admin.customers.show', $customer) }}">Riwayat</a></td>
              </tr>
            @empty
              <tr><td colspan="5" class="empty">Belum ada pelanggan.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $customers->links('admin.pagination') }}
    </div>
  </div>
</x-layouts.panel>
