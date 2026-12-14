<x-layouts.panel :title="$user->exists ? 'Ubah Akun' : 'Tambah Akun'">
  @php
    $role = old('role', $user->roles->first()?->name ?? 'staff');
    $profile = $user->driverProfile;
  @endphp
  <div class="page">
    <header class="page-head">
      <div><h1>{{ $user->exists ? $user->name : 'Tambah Akun' }}</h1><p><a class="link" href="{{ route('admin.users.index') }}">&larr; Kembali ke daftar</a></p></div>
    </header>
    <form class="panel form" method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
      @csrf
      @if ($user->exists) @method('PUT') @endif
      <label>Nama<input name="name" value="{{ old('name', $user->name) }}" maxlength="100" required></label>
      <label>Email (untuk masuk)<input type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
      <label>Nomor WhatsApp<input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20"></label>
      <label>Password {{ $user->exists ? '(kosongkan jika tidak diganti)' : '' }}<input type="password" name="password" minlength="8" autocomplete="new-password" @required(! $user->exists)></label>
      <label>Role
        <select name="role" data-role>
          @foreach (\App\Enums\Role::cases() as $item)
            <option value="{{ $item->value }}" @selected($role === $item->value)>{{ $item->label() }}</option>
          @endforeach
        </select></label>
      <label class="tick"><input type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : $user->is_active)> Akun aktif</label>

      <label class="full tick" data-for="staff"><input type="checkbox" name="can_record" value="1" @checked(old('_token') ? old('can_record') : ($user->exists && $user->hasDirectPermission('payments.record')))> Boleh mencatat pembayaran</label>
      <label class="full tick" data-for="staff"><input type="checkbox" name="can_expense" value="1" @checked(old('_token') ? old('can_expense') : ($user->exists && $user->hasDirectPermission('expenses.record')))> Boleh mencatat pengeluaran</label>

      <label data-for="driver">Nomor SIM<input name="license_number" value="{{ old('license_number', $profile?->license_number) }}" maxlength="30"></label>
      <label data-for="driver">SIM berlaku sampai<input type="date" name="license_expires_at" value="{{ old('license_expires_at', $profile?->license_expires_at?->format('Y-m-d')) }}"></label>
      <label data-for="driver">Status sopir
        <select name="driver_status">
          <option value="active" @selected(old('driver_status', $profile?->status ?? 'active') === 'active')>Bisa ditugaskan</option>
          <option value="inactive" @selected(old('driver_status', $profile?->status) === 'inactive')>Tidak bisa ditugaskan</option>
        </select></label>

      <div class="full"><button class="btn">Simpan</button></div>
    </form>
  </div>
</x-layouts.panel>
