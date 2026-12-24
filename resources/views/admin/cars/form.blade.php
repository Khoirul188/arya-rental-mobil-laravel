<x-layouts.panel :title="$car->exists ? $car->name : 'Tambah Mobil'">
  <div class="page">
    <header class="page-head">
      <div>
        <h1>{{ $car->exists ? $car->name : 'Tambah Mobil' }}</h1>
        <p><a class="link" href="{{ route('admin.cars.index') }}">&larr; Kembali ke daftar mobil</a></p>
      </div>
      @if ($car->exists && $car->status === \App\Enums\CarStatus::Active)
        <a class="btn ghost" href="{{ route('fleet.show', $car->slug) }}" target="_blank" rel="noopener">Lihat di website</a>
      @endif
    </header>

    @if ($categories->isEmpty())
      <p class="alert err">Buat kategori terlebih dahulu di menu <a class="link" href="{{ route('admin.categories.index') }}">Kategori</a>.</p>
    @endif

    <form class="panel form" method="POST" enctype="multipart/form-data"
          action="{{ $car->exists ? route('admin.cars.update', $car) : route('admin.cars.store') }}">
      @csrf
      @if ($car->exists) @method('PUT') @endif

      <label>Nama mobil<input name="name" value="{{ old('name', $car->name) }}" maxlength="255" required placeholder="Toyota Avanza G"></label>
      <label>Kategori
        <select name="category_id" required>
          <option value="">Pilih kategori</option>
          @foreach ($categories as $item)
            <option value="{{ $item->id }}" @selected(old('category_id', $car->category_id) == $item->id)>{{ $item->name }}</option>
          @endforeach
        </select>
      </label>
      <label>Merek<input name="brand" value="{{ old('brand', $car->brand) }}" maxlength="50" required></label>
      <label>Model<input name="model" value="{{ old('model', $car->model) }}" maxlength="50" required></label>
      <label>Plat nomor<input name="license_plate" value="{{ old('license_plate', $car->license_plate) }}" maxlength="15" required placeholder="K 1234 AB"></label>
      <label>Odometer saat ini (km)<input type="number" name="odometer" value="{{ old('odometer', $car->odometer) }}" min="0" max="5000000" required></label>
      <label>Tahun<input type="number" name="year" value="{{ old('year', $car->year) }}" min="1990" max="{{ now()->year + 1 }}" required></label>
      <label>Transmisi
        <select name="transmission" required>
          @foreach (\App\Http\Requests\Admin\CarRequest::TRANSMISSIONS as $value => $label)
            <option value="{{ $value }}" @selected(old('transmission', $car->transmission) === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </label>
      <label>Bahan bakar
        <select name="fuel_type" required>
          @foreach (\App\Http\Requests\Admin\CarRequest::FUELS as $value => $label)
            <option value="{{ $value }}" @selected(old('fuel_type', $car->fuel_type) === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </label>
      <label>Jumlah kursi<input type="number" name="passenger_capacity" value="{{ old('passenger_capacity', $car->passenger_capacity) }}" min="1" max="60" required></label>
      <label>Harga per hari (Rp)<input type="number" name="price_per_day" value="{{ old('price_per_day', $car->price_per_day) }}" min="1" step="1" required></label>
      <label>Status
        <select name="status" required>
          @foreach (\App\Enums\CarStatus::cases() as $item)
            <option value="{{ $item->value }}" @selected(old('status', $car->status?->value) === $item->value)>{{ $item->label() }}</option>
          @endforeach
        </select>
        <small>Hanya mobil berstatus Aktif yang tampil di website.</small>
      </label>
      <label>Fasilitas<input name="features" value="{{ old('features', implode(', ', $car->features ?? [])) }}" maxlength="500" placeholder="AC, Audio, Kamera mundur"><small>Pisahkan dengan koma.</small></label>
      <label class="full">Deskripsi<textarea name="description" rows="3" maxlength="2000">{{ old('description', $car->description) }}</textarea></label>
      <label class="full">Ketentuan khusus<textarea name="terms" rows="2" maxlength="2000">{{ old('terms', $car->terms) }}</textarea></label>

      @unless ($car->exists)
        <label class="full">Foto<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
          <small>JPG, PNG, atau WebP. Maksimal 2 MB per foto, 8 foto. Foto pertama menjadi foto utama.</small></label>
      @endunless

      <div class="full"><button class="btn">{{ $car->exists ? 'Simpan Perubahan' : 'Simpan Mobil' }}</button></div>
    </form>

    @if ($car->exists)
      <section class="panel">
        <div class="panel-head"><h2>Galeri Foto</h2><span class="muted">{{ $images->count() }} / {{ \App\Support\CarGallery::MAX_PHOTOS }}</span></div>

        <div class="gallery">
          @forelse ($images as $image)
            <figure>
              <img src="{{ asset('storage/'.$image->image_path) }}" alt="Foto {{ $car->name }}">
              <figcaption>
                @if ($image->is_primary)
                  <span class="chip on">Foto utama</span>
                @else
                  <form method="POST" action="{{ route('admin.cars.images.primary', [$car, $image]) }}">
                    @csrf @method('PUT')
                    <button class="link">Jadikan utama</button>
                  </form>
                @endif
                <form method="POST" action="{{ route('admin.cars.images.destroy', [$car, $image]) }}" data-confirm="Hapus foto ini?">
                  @csrf @method('DELETE')
                  <button class="link danger">Hapus</button>
                </form>
              </figcaption>
            </figure>
          @empty
            <p class="muted">Belum ada foto unggahan.</p>
          @endforelse
        </div>

        <form class="filters" method="POST" action="{{ route('admin.cars.images.store', $car) }}" enctype="multipart/form-data">
          @csrf
          <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required aria-label="Pilih foto">
          <button class="btn small">Unggah</button>
          <span class="muted">Maksimal 2 MB per foto.</span>
        </form>
      </section>

      @include('admin.cars.maintenance')

      <section class="panel danger-zone">
        <div><h2>Hapus mobil</h2><p class="muted">Mobil disembunyikan, riwayat transaksi tetap ada, dan bisa dipulihkan.</p></div>
        <form method="POST" action="{{ route('admin.cars.destroy', $car) }}" data-confirm="Hapus mobil {{ $car->name }}?">
          @csrf @method('DELETE')
          <button class="btn dark">Hapus Mobil</button>
        </form>
      </section>
    @endif
  </div>
</x-layouts.panel>
