<x-layouts.site :site="$site" :title="$car->name">
  <div class="subpage-hero">
    <div class="wrap">
      <p class="sub">Detail &amp; Pesan</p>
      <h1>Ajukan pemesanan mobil</h1>
      <p class="lead-sub">Lengkapi form singkat di bawah ini. Jadwal dan jenis layanan otomatis mengikuti hasil
        pencarian Anda.</p>
    </div>
  </div>
  <div class="subpage">
    <div class="wrap">
      <div class="detail-bar">
        <a class="link-btn" href="{{ route('fleet', $query) }}">&larr; Kembali ke Armada</a>
        <div class="detail-switch">
          <label for="detail-select">Pilih Armada:</label>
          <select id="detail-select">
            @foreach ($cars as $item)
              <option value="{{ route('fleet.show', ['car' => $item->slug] + $query) }}" @selected($item->id === $car->id)>
                {{ $item->name }} (Rp{{ number_format($item->price_per_day, 0, ',', '.') }}/hari)
              </option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="detail-grid">
        <div class="detail-card">
          <img src="{{ \App\Support\CarPhoto::url($car) }}" width="360" height="220" alt="Foto {{ $car->name }}">
          <span class="detail-cat">{{ $car->category->name }}</span>
          <h2>{{ $car->name }}</h2>
          <p class="detail-desc">{{ $car->description }}</p>
          <x-site.car-spec :car="$car" />
          <p class="price"><b>Rp{{ number_format($car->price_per_day, 0, ',', '.') }}</b> /PER HARI</p>
          <div class="est-box" id="estimate" data-price="{{ $car->price_per_day }}" data-driver-fee="{{ $driverFee }}" data-min-self="{{ \App\Support\RentalPolicy::minHours(\App\Enums\RentalType::SelfDrive) }}" data-min-driver="{{ \App\Support\RentalPolicy::minHours(\App\Enums\RentalType::WithDriver) }}">
            <span>Isi jadwal untuk melihat estimasi</span>
            <strong>Rp{{ number_format($car->price_per_day, 0, ',', '.') }} / hari</strong>
          </div>
        </div>
        <div class="order-card">
          <h2>Form Pemesanan</h2>
          <p class="order-sub">Tanpa perlu membuat akun. Admin akan segera menghubungi Anda via WhatsApp.</p>
          @if ($unavailable)
            <p class="msg">Mobil ini sudah terpakai pada jadwal pencarian Anda. Ubah jadwal atau pilih mobil lain.</p>
          @endif
          @if ($errors->any())
            <div class="msg" role="alert">
              @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
              @endforeach
            </div>
          @endif
          <form id="order-form" class="order-grid" method="POST" action="{{ route('booking.store', $car->slug) }}" enctype="multipart/form-data" data-once>
            @csrf
            {{-- Jebakan bot: orang tidak melihat kolom ini, jadi harus tetap kosong. --}}
            <div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <div class="form-group">
              <label for="ord-name">Nama Lengkap</label>
              <input id="ord-name" name="name" type="text" value="{{ old('name') }}" maxlength="100" placeholder="Nama Anda" autocomplete="name" required>
            </div>
            <div class="form-group">
              <label for="ord-wa">Nomor WhatsApp</label>
              <input id="ord-wa" name="phone" type="tel" value="{{ old('phone') }}" maxlength="20" placeholder="08xxxxxxxxxx" autocomplete="tel" required>
            </div>
            <div class="form-group full">
              <label for="ord-addr">Alamat</label>
              <textarea id="ord-addr" name="address" maxlength="500" placeholder="Alamat domisili saat ini" required>{{ old('address') }}</textarea>
            </div>
            <div class="form-group">
              <label for="ord-start">Jadwal Mulai</label>
              <input id="ord-start" name="start_at" type="datetime-local" value="{{ old('start_at', request('mulai')) }}" min="{{ now()->addMinutes(\App\Support\RentalPolicy::leadMinutes())->format('Y-m-d\TH:i') }}" required>
            </div>
            <div class="form-group">
              <label for="ord-end">Jadwal Selesai</label>
              <input id="ord-end" name="end_at" type="datetime-local" value="{{ old('end_at', request('selesai')) }}" min="{{ now()->format('Y-m-d\TH:i') }}" required>
            </div>
            <div class="form-group full">
              <label for="ord-service">Jenis Layanan</label>
              <select id="ord-service" name="rental_type">
                <option value="self_drive" @selected(old('rental_type', request('layanan')) === 'self_drive')>Lepas kunci</option>
                <option value="with_driver" @selected(old('rental_type', request('layanan')) === 'with_driver')>Dengan sopir</option>
              </select>
            </div>
            <div class="form-group">
              <label for="ord-pickup" data-lbl="Lokasi Ambil|Lokasi Penjemputan">Lokasi Ambil</label>
              <input id="ord-pickup" name="pickup_location" type="text" value="{{ old('pickup_location') }}" maxlength="255" placeholder="Garasi / alamat penjemputan" data-ph="Garasi / alamat pengambilan|Alamat penjemputan" required>
            </div>
            <div class="form-group">
              <label for="ord-return" data-lbl="Lokasi Kembali|Lokasi Tujuan">Lokasi Kembali</label>
              <input id="ord-return" name="return_location" type="text" value="{{ old('return_location') }}" maxlength="255" placeholder="Garasi / alamat pengembalian" data-ph="Garasi / alamat pengembalian|Alamat atau kota tujuan" required>
            </div>
            <div class="form-group full promo-field">
              <label for="ord-promo">Kode Promo (opsional)</label>
              <input id="ord-promo" name="promo_code" type="text" value="{{ old('promo_code') }}" maxlength="30" placeholder="Punya kode promo?" autocomplete="off" style="text-transform:uppercase">
              <span class="hint">Potongan dihitung dari tarif mobil saat pengajuan dikirim.</span>
            </div>
            @php $selfDrive = old('rental_type', request('layanan')) !== 'with_driver'; @endphp
            <div class="doc-fields full" id="ord-docs" @if (! $selfDrive) hidden @endif>
              @foreach (\App\Models\BookingDocument::REQUIRED as $type => $label)
                <div class="form-group">
                  <label for="ord-{{ $type }}">Foto {{ $label }}</label>
                  <input id="ord-{{ $type }}" name="{{ $type }}" type="file" accept="image/jpeg,image/png,image/webp" data-shrink @required($selfDrive) @disabled(! $selfDrive)>
                </div>
              @endforeach
              <p class="order-sub">Wajib untuk lepas kunci. Foto harus jelas terbaca. Disimpan privat dan hanya dilihat Admin untuk verifikasi.@if ($errors->any()) Pilih ulang fotonya sebelum mengirim lagi.@endif</p>
            </div>
            <div class="order-actions">
              <button class="btn" type="submit">Kirim Pemesanan</button>
              @if ($site['whatsapp'])
                <a class="btn dark" target="_blank" rel="noopener"
                  href="https://wa.me/{{ $site['whatsapp'] }}?text={{ rawurlencode('Halo, saya ingin bertanya tentang sewa '.$car->name) }}">Tanya lewat WhatsApp</a>
              @endif
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</x-layouts.site>
