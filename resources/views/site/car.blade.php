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
          <div class="est-box" id="estimate" data-price="{{ $car->price_per_day }}" data-driver-fee="{{ $driverFee }}">
            <span>Isi jadwal untuk melihat estimasi</span>
            <strong>Rp{{ number_format($car->price_per_day, 0, ',', '.') }} / hari</strong>
          </div>
        </div>
        <div class="order-card">
          <h2>Form Pemesanan</h2>
          <p class="order-sub">Tanpa perlu membuat akun. Admin akan segera menghubungi Anda via WhatsApp.</p>
          {{-- Penyimpanan pemesanan dibuat di tahap 6, karena itu tombol kirim masih nonaktif. --}}
          <form id="order-form" class="order-grid" novalidate>
            <div class="form-group">
              <label for="ord-name">Nama Lengkap</label>
              <input id="ord-name" type="text" placeholder="Nama Anda" required>
            </div>
            <div class="form-group">
              <label for="ord-wa">Nomor WhatsApp</label>
              <input id="ord-wa" type="tel" inputmode="numeric" pattern="(08|62)[0-9]{8,13}" placeholder="08xxxxxxxxxx" required>
            </div>
            <div class="form-group full">
              <label for="ord-addr">Alamat</label>
              <textarea id="ord-addr" placeholder="Alamat domisili saat ini" required></textarea>
            </div>
            <div class="form-group">
              <label for="ord-start">Jadwal Mulai</label>
              <input id="ord-start" type="datetime-local" value="{{ request('mulai') }}" min="{{ now()->format('Y-m-d\TH:i') }}" required>
            </div>
            <div class="form-group">
              <label for="ord-end">Jadwal Selesai</label>
              <input id="ord-end" type="datetime-local" value="{{ request('selesai') }}" min="{{ now()->format('Y-m-d\TH:i') }}" required>
            </div>
            <div class="form-group full">
              <label for="ord-service">Jenis Layanan</label>
              <select id="ord-service">
                <option value="self_drive" @selected(request('layanan') === 'self_drive')>Lepas kunci</option>
                <option value="with_driver" @selected(request('layanan') === 'with_driver')>Dengan sopir</option>
              </select>
            </div>
            <div class="form-group">
              <label for="ord-pickup">Lokasi Ambil</label>
              <input id="ord-pickup" type="text" placeholder="Garasi / alamat penjemputan" required>
            </div>
            <div class="form-group">
              <label for="ord-return">Lokasi Kembali</label>
              <input id="ord-return" type="text" placeholder="Garasi / alamat pengembalian" required>
            </div>
            <p class="msg" style="grid-column:1/-1">Pengiriman pemesanan online segera tersedia.</p>
            <div class="order-actions">
              <button class="btn" type="submit" disabled>Kirim Pemesanan</button>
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
