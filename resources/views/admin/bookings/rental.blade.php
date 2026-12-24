@php
  $handover = $booking->handover;
  $returned = $booking->rentalReturn;
  $fuel = fn ($level) => $level.'/8'.($level === 8 ? ' (penuh)' : ($level === 0 ? ' (kosong)' : ''));
  $duration = fn ($minutes) => intdiv($minutes, 60).' jam '.($minutes % 60).' menit';
  $blocker = $approved && ! $handover ? \App\Services\RentalService::handoverBlocker($booking) : null;
@endphp
<section class="panel" id="operasional">
  <div class="panel-head">
    <h2>Serah Terima &amp; Pengembalian</h2>
    <span class="muted">{{ $returned ? 'Sudah kembali' : ($handover ? 'Sedang disewa' : 'Belum diambil') }}</span>
  </div>

  @if ($handover)
    <dl class="money">
      <dt>Diambil</dt><dd>{{ $handover->handover_date->format('d/m/Y H:i') }} oleh {{ $handover->staff->name }}</dd>
      <dt>Odometer awal</dt><dd>{{ number_format($handover->odometer, 0, ',', '.') }} km</dd>
      <dt>BBM awal</dt><dd>{{ $fuel($handover->fuel_level) }}</dd>
      @if ($handover->condition_notes)<dt>Kondisi awal</dt><dd>{{ $handover->condition_notes }}</dd>@endif
      @if ($booking->rental_type === \App\Enums\RentalType::SelfDrive)
        <dt>Jaminan</dt>
        <dd>
          @if ($handover->guarantee_type === 'none') Tidak ada
          @else
            {{ $handover->guaranteeLabel() }} &middot;
            @if ($handover->guarantee_returned_at) <b>Diselesaikan {{ $handover->guarantee_returned_at->format('d/m/Y H:i') }}</b>
              @if ($handover->guarantee_type === 'cash') <br>Dipotong {{ $rupiah($handover->guarantee_deducted) }}, dikembalikan tunai {{ $rupiah($handover->guarantee_value - $handover->guarantee_deducted) }} @endif
            @else <b>Ditahan</b> @endif
          @endif
        </dd>
      @endif
      @can('handovers.manage')
        <dt>Foto awal</dt><dd><a class="link" href="{{ route('admin.bookings.photo', [$booking, 'serah']) }}" target="_blank" rel="noopener">Lihat foto</a></dd>
      @endcan
      @if ($returned)
        <dt>Kembali</dt><dd>{{ $returned->return_date->format('d/m/Y H:i') }} oleh {{ $returned->staff->name }}</dd>
        <dt>Odometer akhir</dt><dd>{{ number_format($returned->odometer, 0, ',', '.') }} km ({{ number_format($returned->odometer - $handover->odometer, 0, ',', '.') }} km ditempuh)</dd>
        <dt>BBM akhir</dt><dd>{{ $fuel($returned->fuel_level) }}</dd>
        @if ($returned->condition_notes)<dt>Catatan</dt><dd>{{ $returned->condition_notes }}</dd>@endif
        <dt>Terlambat</dt><dd>{{ $returned->late_minutes ? $duration($returned->late_minutes) : 'Tidak' }}</dd>
        <dt>Denda terlambat</dt><dd>{{ $rupiah($returned->late_fee) }}</dd>
        <dt>Kerusakan</dt><dd>{{ $rupiah($returned->damage_fee) }}</dd>
        @foreach (['outstation_fee' => 'Biaya luar kota', 'fuel_fee' => 'Biaya BBM', 'toll_fee' => 'Biaya tol dan parkir'] as $field => $label)
          @if ($returned->$field > 0)<dt>{{ $label }}</dt><dd>{{ $rupiah($returned->$field) }}</dd>@endif
        @endforeach
        <dt>Biaya lain</dt><dd>{{ $rupiah($returned->additional_fee) }}</dd>
        <dt>Total tambahan</dt><dd><b>{{ $rupiah($returned->total_additional_fee) }}</b></dd>
        @can('handovers.manage')
          <dt>Foto akhir</dt><dd><a class="link" href="{{ route('admin.bookings.photo', [$booking, 'kembali']) }}" target="_blank" rel="noopener">Lihat foto</a></dd>
        @endcan
      @endif
    </dl>
  @endif

  @if ($blocker)
    <p class="muted">{{ $blocker }}</p>
  @elseif ($approved && ! $handover)
    @can('handovers.manage')
      <form class="form record" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.handover', $booking) }}" data-confirm="Catat serah terima? Data ini tidak bisa diubah.">
        @csrf
        <p class="full"><b>Catat serah terima</b></p>
        <label>Waktu diambil<input type="datetime-local" name="handover_date" value="{{ old('handover_date', now()->format('Y-m-d\TH:i')) }}" required></label>
        <label>Odometer (km)<input type="number" name="odometer" min="{{ $booking->car->odometer }}" value="{{ old('odometer', $booking->car->odometer) }}" required>
          <small class="muted">Terisi dari odometer mobil. Ubah hanya jika angka di dasbor berbeda.</small></label>
        <label>Bahan bakar
          <select name="fuel_level">
            @for ($level = 8; $level >= 0; $level--)<option value="{{ $level }}" @selected((int) old('fuel_level', 8) === $level)>{{ $fuel($level) }}</option>@endfor
          </select>
        </label>
        <label>Foto mobil<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-shrink required></label>
        <label class="full">Kondisi (lecet, penyok, kelengkapan)<textarea name="condition_notes" rows="2" maxlength="1000">{{ old('condition_notes') }}</textarea></label>
        @if ($booking->rental_type === \App\Enums\RentalType::SelfDrive)
          <label>Jaminan{{ \App\Services\RentalService::guaranteeRequired() ? ' (wajib)' : '' }}
            <select name="guarantee_type">
              @unless (\App\Services\RentalService::guaranteeRequired())<option value="none">Tanpa jaminan</option>@endunless
              @foreach (\App\Models\RentalHandover::GUARANTEES as $value => $label)<option value="{{ $value }}" @selected(old('guarantee_type') === $value)>{{ $label }}</option>@endforeach
            </select>
          </label>
          <label>Nominal jaminan tunai (Rp)<input type="number" name="guarantee_value" min="1" value="{{ old('guarantee_value') }}"></label>
          <label class="full">Keterangan jaminan (mis. plat motor, jenis kartu)<input name="guarantee_note" maxlength="200" value="{{ old('guarantee_note') }}"></label>
          <label class="full tick"><input type="checkbox" name="documents_checked" value="1" required> KTP dan SIM asli sudah dicocokkan</label>
        @endif
        <div class="full"><button class="btn">Simpan Serah Terima</button></div>
      </form>
    @endcan
  @elseif ($approved && ! $returned)
    @can('returns.manage')
      @php $late = \App\Services\RentalService::lateness($booking, now()); @endphp
      <form class="form record" method="POST" enctype="multipart/form-data" action="{{ route('admin.bookings.return', $booking) }}" data-confirm="Catat pengembalian? Data dan biayanya tidak bisa diubah.">
        @csrf
        <p class="full"><b>Catat pengembalian</b></p>
        @if ($late['minutes'] > 0)
          <p class="full">Sekarang sudah lewat {{ $duration($late['minutes']) }} dari jadwal. Denda jika kembali sekarang: <b>{{ $rupiah($late['fee']) }}</b></p>
        @endif
        <label>Waktu kembali<input type="datetime-local" name="return_date" value="{{ old('return_date', now()->format('Y-m-d\TH:i')) }}" required></label>
        <label>Odometer akhir (km)<input type="number" name="odometer" min="{{ $handover->odometer }}" value="{{ old('odometer', $handover->odometer) }}" required>
          <small class="muted">Terisi dari odometer awal ({{ number_format($handover->odometer, 0, ',', '.') }} km). Ganti dengan angka di dasbor sekarang.</small></label>
        <label>Bahan bakar
          <select name="fuel_level">
            @for ($level = 8; $level >= 0; $level--)<option value="{{ $level }}" @selected((int) old('fuel_level', $handover->fuel_level) === $level)>{{ $fuel($level) }}</option>@endfor
          </select>
        </label>
        <label>Kondisi mobil
          <select name="condition">
            <option value="good" @selected(old('condition') === 'good')>Baik, siap disewakan</option>
            <option value="needs_repair" @selected(old('condition') === 'needs_repair')>Perlu perbaikan</option>
          </select>
        </label>
        <label>Biaya kerusakan (Rp)<input type="number" name="damage_fee" min="0" value="{{ old('damage_fee', 0) }}"></label>
        <label>Biaya luar kota (Rp)<input type="number" name="outstation_fee" min="0" value="{{ old('outstation_fee', 0) }}"></label>
        <label>Biaya BBM (Rp)<input type="number" name="fuel_fee" min="0" value="{{ old('fuel_fee', 0) }}"></label>
        <label>Biaya tol dan parkir (Rp)<input type="number" name="toll_fee" min="0" value="{{ old('toll_fee', 0) }}"></label>
        <label>Biaya lain (Rp)<input type="number" name="additional_fee" min="0" value="{{ old('additional_fee', 0) }}"></label>
        <p class="full muted">BBM awal {{ $fuel($handover->fuel_level) }}. Isi biaya BBM jika bensin kembali kurang dari awal dan pelanggan menanggungnya; biaya luar kota, tol, dan parkir diisi jika ditagihkan.</p>
        <label class="full">Foto mobil<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-shrink required></label>
        <label class="full">Catatan (wajib jika ada biaya, kerusakan, atau denda dibebaskan)<textarea name="condition_notes" rows="2" maxlength="1000">{{ old('condition_notes') }}</textarea></label>
        <label class="full tick"><input type="checkbox" name="waive_late" value="1" @checked(old('waive_late'))> Bebaskan denda terlambat</label>
        <div class="full"><button class="btn">Simpan Pengembalian</button></div>
      </form>
    @endcan
  @endif

  @if ($approved && ! $handover && $booking->start_at->isPast())
    @can('handovers.manage')
      <form class="form record" method="POST" action="{{ route('admin.bookings.no-show', $booking) }}"
            data-confirm="Tandai pelanggan tidak datang? DP tidak dikembalikan dan jadwal mobil dibebaskan. Tidak bisa dibatalkan.">
        @csrf
        <p class="full"><b>Pelanggan tidak datang</b></p>
        <p class="full muted">Jadwal mulai sudah lewat dan mobil belum diserahkan. DP tetap diterima; kelebihan di atas DP bisa dikembalikan di bagian Pembayaran.</p>
        <label class="full">Catatan (opsional)<input type="text" name="note" maxlength="300" value="{{ old('note') }}" placeholder="Misalnya: sudah dihubungi lewat WhatsApp, tidak ada jawaban"></label>
        <div class="full"><button class="btn dark">Tandai Tidak Datang</button></div>
      </form>
    @endcan
  @endif

  @if ($approved && $returned)
    @can('returns.manage')
      @if ($handover->guaranteeHeld())
        @php $plan = \App\Services\RentalService::guaranteeSettlement($booking); $cashG = $handover->guarantee_type === 'cash'; @endphp
        @if (! $cashG && $summary['remaining'] > 0)
          <p class="record">Masih ada sisa tagihan {{ $rupiah($summary['remaining']) }}. Catat pembayarannya di bagian Pembayaran, lalu kembalikan jaminan.</p>
        @else
          <form class="record" method="POST" action="{{ route('admin.bookings.guarantee', $booking) }}" data-confirm="Selesaikan jaminan {{ $handover->guaranteeLabel() }}?">
            @csrf
            <p>Jaminan masih ditahan: <b>{{ $handover->guaranteeLabel() }}</b>.</p>
            @if ($cashG)
              <p>Tagihan tambahan {{ $rupiah($summary['remaining']) }}: dipotong dari jaminan <b>{{ $rupiah($plan['deduct']) }}</b>,
                uang tunai yang dikembalikan <b>{{ $rupiah($plan['refund']) }}</b>@if ($plan['remaining_after'] > 0), sisa tagihan yang masih harus dibayar pelanggan <b>{{ $rupiah($plan['remaining_after']) }}</b>@endif.</p>
            @endif
            <button class="btn">{{ $cashG && $plan['deduct'] > 0 ? 'Potong dan Kembalikan Jaminan' : 'Jaminan Sudah Dikembalikan' }}</button>
          </form>
        @endif
      @elseif ($summary['remaining'] > 0)
        <p class="record">Masih ada sisa tagihan {{ $rupiah($summary['remaining']) }}. Catat pembayarannya di bagian Pembayaran.</p>
      @else
        <form class="record" method="POST" action="{{ route('admin.bookings.complete', $booking) }}" data-confirm="Selesaikan pemesanan {{ $booking->booking_code }}?">
          @csrf
          <button class="btn">Selesaikan Pemesanan</button>
        </form>
      @endif
    @endcan
  @endif
</section>
