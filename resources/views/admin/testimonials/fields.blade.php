@php $v = fn (string $key, $default = '') => old($key, $testimonial?->{$key} ?? $default); @endphp
<label>Nama pelanggan<input name="customer_name" value="{{ $v('customer_name') }}" maxlength="100" required></label>
<label>Bintang
  <select name="rating">
    @foreach ([5, 4, 3, 2, 1] as $star)
      <option value="{{ $star }}" @selected((int) $v('rating', 5) === $star)>{{ $star }} bintang</option>
    @endforeach
  </select></label>
<label class="full">Isi testimoni<textarea name="content" rows="3" maxlength="400" required>{{ $v('content') }}</textarea></label>
<label class="full tick"><input type="checkbox" name="is_published" value="1" @checked(old('_token') ? old('is_published') : ($testimonial ? $testimonial->is_published : false))> Tayangkan di landing page</label>
<div class="full media-field">
  @if ($testimonial?->photo_path)
    <img class="media-thumb round" src="{{ \App\Support\Media::url($testimonial->photo_path) }}" alt="Foto {{ $testimonial->customer_name }}">
  @endif
  <label>Foto pelanggan (opsional)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small>Tampil di lingkaran oranye pada landing page. Disarankan persegi, JPG/PNG/WebP maksimal 2 MB. Tanpa foto, tampil avatar bawaan. Pakai foto hanya dengan izin pelanggan.</small></label>
  @if ($testimonial?->photo_path)
    <label class="tick"><input type="checkbox" name="remove_photo" value="1"> Hapus foto ini</label>
  @endif
</div>
