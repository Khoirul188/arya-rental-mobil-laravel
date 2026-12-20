<x-layouts.panel title="Pemesanan Baru">
  <div class="page">
    <header class="page-head">
      <div>
        <h1>Pemesanan Baru</h1>
        <p><a class="link" href="{{ route('admin.bookings.index') }}">&larr; Kembali ke daftar</a></p>
      </div>
    </header>

    <form class="panel form" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.store') }}">
      @csrf
      <p class="full muted">Untuk pelanggan yang datang langsung atau menghubungi lewat WhatsApp/telepon. Jadwal mulai boleh sekarang. Lama sewa minimal tetap berlaku.</p>

      <label>Asal pesanan
        <select name="source" required>
          @foreach ($sources as $value => $label)<option value="{{ $value }}" @selected(old('source', 'walk_in') === $value)>{{ $label }}</option>@endforeach
        </select></label>
      <label>Mobil
        <select name="car_id" required>
          <option value="">Pilih mobil</option>
          @foreach ($cars as $car)
            <option value="{{ $car->id }}" @selected(old('car_id') == $car->id)>{{ $car->name }} - {{ $car->license_plate }} (Rp{{ number_format($car->price_per_day, 0, ',', '.') }}/hari)</option>
          @endforeach
        </select></label>
      <label>Nama pelanggan<input name="name" value="{{ old('name') }}" maxlength="100" required></label>
      <label>Nomor WhatsApp<input type="tel" name="phone" value="{{ old('phone') }}" maxlength="20" placeholder="08xxxxxxxxxx" required></label>
      <label class="full">Alamat<textarea name="address" rows="2" maxlength="500" required>{{ old('address') }}</textarea></label>
      <label>Jenis layanan
        <select name="rental_type" required>
          @foreach (\App\Enums\RentalType::cases() as $type)<option value="{{ $type->value }}" @selected(old('rental_type', 'self_drive') === $type->value)>{{ $type->label() }}</option>@endforeach
        </select></label>
      <span></span>
      <label>Mulai<input type="datetime-local" name="start_at" value="{{ old('start_at', now()->format('Y-m-d\TH:i')) }}" required></label>
      <label>Selesai<input type="datetime-local" name="end_at" value="{{ old('end_at', now()->addDay()->format('Y-m-d\TH:i')) }}" required></label>
      <label>Lokasi ambil / penjemputan<input name="pickup_location" value="{{ old('pickup_location', 'Garasi') }}" maxlength="255" required></label>
      <label>Lokasi kembali / tujuan<input name="return_location" value="{{ old('return_location', 'Garasi') }}" maxlength="255" required></label>
      <label class="full">Kode promo (opsional)<input name="promo_code" value="{{ old('promo_code') }}" maxlength="30" autocomplete="off" style="text-transform:uppercase"></label>
      <label>Foto KTP (wajib untuk lepas kunci)<input type="file" name="ktp" accept="image/jpeg,image/png,image/webp" data-shrink></label>
      <label>Foto SIM (wajib untuk lepas kunci)<input type="file" name="sim" accept="image/jpeg,image/png,image/webp" data-shrink></label>
      <label class="full tick"><input type="checkbox" name="approve_now" value="1" @checked(old('approve_now', true))> Langsung setujui (pelanggan sudah sepakat). Dokumen dianggap sudah diperiksa.</label>
      <div class="full"><button class="btn">Simpan Pemesanan</button></div>
    </form>
  </div>
</x-layouts.panel>
