@php $v = fn (string $key, $default = '') => old($key, $promo?->{$key} ?? $default); @endphp
<label>Kode promo<input name="code" value="{{ $v('code') }}" maxlength="30" required placeholder="AKHIRTAHUN" style="text-transform:uppercase"></label>
<label>Judul<input name="title" value="{{ $v('title') }}" maxlength="255" required placeholder="Promo akhir tahun"></label>
<label class="full">Deskripsi<input name="description" value="{{ $v('description') }}" maxlength="500" placeholder="Syarat singkat yang tampil di website"></label>
<label>Jenis potongan
  <select name="discount_type">
    @foreach (\App\Models\Promo::TYPES as $value => $label)
      <option value="{{ $value }}" @selected($v('discount_type', 'percent') === $value)>{{ $label }}</option>
    @endforeach
  </select></label>
<label>Nilai (persen 1-100, atau rupiah)<input type="number" name="discount_value" min="1" max="100000000" value="{{ $v('discount_value') }}" required></label>
<label>Mulai berlaku<input type="date" name="starts_at" value="{{ $promo ? old('starts_at', $promo->starts_at->format('Y-m-d')) : old('starts_at', now()->format('Y-m-d')) }}" required></label>
<label>Berlaku sampai (termasuk)<input type="date" name="ends_at" value="{{ $promo ? old('ends_at', $promo->ends_at->format('Y-m-d')) : old('ends_at', now()->addMonth()->format('Y-m-d')) }}" required></label>
<label class="full tick"><input type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : ($promo ? $promo->is_active : true))> Promo aktif</label>
