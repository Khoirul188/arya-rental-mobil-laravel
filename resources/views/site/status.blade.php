<x-layouts.site :site="$site" title="Cek Pemesanan">
  <div class="subpage-hero">
    <div class="wrap">
      <p class="sub">Cek Pemesanan</p>
      <h1>Pantau status booking Anda</h1>
      <p class="lead-sub">Masukkan kode booking dan nomor WhatsApp yang dipakai saat memesan.</p>
    </div>
  </div>
  <div class="subpage">
    <div class="wrap">
      <div class="check-card">
        {{-- Pencarian status dibuat di tahap 6: wajib kode DAN nomor WhatsApp (PRD 9.5). --}}
        <form class="check-form" novalidate>
          <input type="text" placeholder="Kode booking" aria-label="Kode booking" required>
          <input type="tel" inputmode="numeric" placeholder="Nomor WhatsApp" aria-label="Nomor WhatsApp" required>
          <button class="btn" type="submit" disabled>Cek Status</button>
        </form>
        <p class="msg">Cek status online segera tersedia.</p>
      </div>
    </div>
  </div>
</x-layouts.site>
