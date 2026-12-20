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
