<x-layouts.panel title="Harga Sewa">
  <div class="page">
    <header class="page-head">
      <div><h1>Harga Sewa</h1><p>Harga baru berlaku untuk pemesanan berikutnya. Pemesanan lama tidak berubah.</p></div>
    </header>

    <form method="POST" action="{{ route('admin.prices.update') }}">
      @csrf @method('PUT')
      <div class="panel">
        <div class="table-wrap">
          <table>
            <thead><tr><th>Plat</th><th>Mobil</th><th>Harga per hari (Rp)</th></tr></thead>
            <tbody>
              @forelse ($cars as $car)
                <tr>
                  <td data-label="Plat"><span class="plate">{{ $car->license_plate }}</span></td>
                  <td data-label="Mobil"><span><b>{{ $car->name }}</b> <small class="muted">{{ $car->category->name }}</small></span></td>
                  <td data-label="Harga per hari (Rp)">
                    <input type="number" name="prices[{{ $car->id }}]" value="{{ old('prices.'.$car->id, $car->price_per_day) }}" min="1" step="1" required aria-label="Harga {{ $car->name }}">
                  </td>
                </tr>
              @empty
                <tr><td colspan="3" class="empty">Belum ada mobil.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel form">
        <label>Tarif sopir per hari (Rp)<input type="number" name="driver_fee" value="{{ old('driver_fee', $driverFee) }}" min="0" step="1" required>
          <small>Ditambahkan untuk layanan "Dengan sopir".</small></label>
        <div class="full"><button class="btn" @disabled($cars->isEmpty())>Simpan Harga</button></div>
      </div>
    </form>
  </div>
</x-layouts.panel>
