@php $v = fn (string $key, $default = '') => old($key, $faq?->{$key} ?? $default); @endphp
<label class="full">Pertanyaan<input name="question" value="{{ $v('question') }}" maxlength="255" required></label>
<label class="full">Jawaban<textarea name="answer" rows="4" maxlength="1000" required>{{ $v('answer') }}</textarea></label>
<label>Urutan (angka kecil tampil lebih dulu)<input type="number" name="sort_order" min="0" max="9999" value="{{ $v('sort_order') }}" placeholder="Otomatis di urutan terakhir"></label>
<label class="tick"><input type="checkbox" name="is_published" value="1" @checked(old('_token') ? old('is_published') : ($faq ? $faq->is_published : true))> Tayangkan di landing page</label>
