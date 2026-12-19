<x-layouts.panel title="Pengaturan">
  <div class="page">
    <header class="page-head">
      <div><h1>Pengaturan</h1><p>Kontak, pembayaran, dan pengembalian.</p></div>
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
      <label>Syarat mobil boleh diambil
        <select name="handover_requirement">
          <option value="full" @selected(old('handover_requirement', $requirement) === 'full')>Harus lunas</option>
          <option value="dp" @selected(old('handover_requirement', $requirement) === 'dp')>Cukup DP</option>
        </select></label>
      <label>Jaminan lepas kunci
        <select name="guarantee_required">
          <option value="0" @selected((string) old('guarantee_required', $guarantee ? 1 : 0) === '0')>Tidak wajib</option>
          <option value="1" @selected((string) old('guarantee_required', $guarantee ? 1 : 0) === '1')>Wajib saat serah terima</option>
        </select></label>
      <label>Toleransi terlambat (menit)<input type="number" name="late_tolerance_minutes" min="0" max="1440" value="{{ old('late_tolerance_minutes', $tolerance) }}" required></label>
      <label>Denda per jam (% tarif harian)<input type="number" name="late_fee_percent" min="0" max="100" value="{{ old('late_fee_percent', $latePercent) }}" required></label>
      <p class="full"><b>Aturan waktu sewa</b></p>
      <label>Pesan paling cepat sebelum mulai (menit)<input type="number" name="min_lead_minutes" min="0" max="1440" value="{{ old('min_lead_minutes', $policy['min_lead_minutes']) }}" required></label>
      <label>Durasi minimal lepas kunci (jam)<input type="number" name="min_hours_self_drive" min="1" max="720" value="{{ old('min_hours_self_drive', $policy['min_hours_self_drive']) }}" required></label>
      <label>Durasi minimal dengan sopir (jam)<input type="number" name="min_hours_with_driver" min="1" max="720" value="{{ old('min_hours_with_driver', $policy['min_hours_with_driver']) }}" required></label>
      <label>Toleransi bayar setelah jadwal mulai (menit)<input type="number" name="payment_grace_minutes" min="0" max="720" value="{{ old('payment_grace_minutes', $policy['payment_grace_minutes']) }}" required></label>
      <label>Mobil boleh diambil lebih awal (menit)<input type="number" name="early_pickup_minutes" min="0" max="1440" value="{{ old('early_pickup_minutes', $policy['early_pickup_minutes']) }}" required></label>
      <label>Jeda antar sewa satu mobil (menit)<input type="number" name="buffer_minutes" min="0" max="720" value="{{ old('buffer_minutes', $policy['buffer_minutes']) }}" required></label>
      <p class="full muted">Perubahan batas bayar berlaku untuk persetujuan berikutnya. Denda dihitung saat pengembalian dicatat.</p>
      <div class="full"><button class="btn">Simpan</button></div>
    </form>
  </div>
</x-layouts.panel>
