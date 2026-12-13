<x-layouts.panel title="Pengaturan">
  <div class="page">
    <header class="page-head">
      <div><h1>Pengaturan</h1><p>Kontak dan aturan pembayaran.</p></div>
    </header>

    <form class="panel form" method="POST" action="{{ route('admin.settings.update') }}">
      @csrf
      @method('PUT')
      <label class="full">Nomor WhatsApp usaha
        <input type="tel" name="whatsapp" value="{{ old('whatsapp', $whatsapp) }}" maxlength="20" placeholder="08xxxxxxxxxx"></label>
      <label class="full">Rekening tujuan transfer
        <textarea name="bank_accounts" rows="3" maxlength="500" placeholder="Satu rekening per baris: nama bank, nomor, atas nama" required>{{ old('bank_accounts', $banks) }}</textarea></label>
      <label>DP minimal (%)<input type="number" name="dp_percent" min="1" max="100" value="{{ old('dp_percent', $dpPercent) }}" required></label>
      <label>Batas bayar setelah disetujui (jam)<input type="number" name="payment_due_hours" min="1" max="168" value="{{ old('payment_due_hours', $dueHours) }}" required></label>
      <p class="full muted">Perubahan batas bayar berlaku untuk persetujuan berikutnya.</p>
      <div class="full"><button class="btn">Simpan</button></div>
    </form>
  </div>
</x-layouts.panel>
