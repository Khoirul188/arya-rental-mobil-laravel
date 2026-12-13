@props(['cars', 'trashed' => false])
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>No</th><th>Plat</th><th>Mobil</th><th>Status</th><th>Harga / hari</th><th><span class="sr">Aksi</span></th></tr>
    </thead>
    <tbody>
      @forelse ($cars as $car)
        <tr>
          <td data-label="No">{{ $cars->firstItem() + $loop->index }}</td>
          <td data-label="Plat"><span class="plate">{{ $car->license_plate }}</span></td>
          <td data-label="Mobil">
            <span class="car-cell">
              <img src="{{ \App\Support\CarPhoto::url($car) }}" width="56" height="40" alt="">
              <span><b>{{ $car->name }}</b><small>{{ $car->category->name }}</small></span>
            </span>
          </td>
          <td data-label="Status"><x-panel.status :status="$car->status" /></td>
          <td data-label="Harga / hari">Rp{{ number_format($car->price_per_day, 0, ',', '.') }}</td>
          <td class="actions">
            @can('cars.manage')
              @if ($trashed)
                <form method="POST" action="{{ route('admin.cars.restore', $car->id) }}">
                  @csrf
                  <button class="btn small">Pulihkan</button>
                </form>
              @else
                <a class="btn small" href="{{ route('admin.cars.edit', $car) }}">Detail</a>
              @endif
            @endcan
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty">Tidak ada mobil yang cocok.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $cars->links('admin.pagination') }}
