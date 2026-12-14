<x-layouts.panel title="Pengguna">
  <div class="page">
    <header class="page-head">
      <div><h1>Pengguna</h1><p>Akun Admin, Staf, Sopir, dan Pemilik.</p></div>
      <a class="btn" href="{{ route('admin.users.create') }}">Tambah Akun</a>
    </header>
    <div class="panel">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Nama</th><th>Role</th><th>WhatsApp</th><th>Akun</th><th><span class="sr">Aksi</span></th></tr></thead>
          <tbody>
            @foreach ($users as $user)
              @php $role = \App\Enums\Role::tryFrom($user->roles->first()?->name ?? ''); @endphp
              <tr>
                <td data-label="Nama"><span><b>{{ $user->name }}</b><br><small class="muted">{{ $user->email }}</small></span></td>
                <td data-label="Role"><span>{{ $role?->label() ?? '-' }}
                  @if ($role === \App\Enums\Role::Driver && $user->driverProfile)<br><small class="muted">SIM s.d. {{ $user->driverProfile->license_expires_at->format('d/m/Y') }}</small>@endif</span></td>
                <td data-label="WhatsApp">{{ $user->phone ?: '-' }}</td>
                <td data-label="Akun">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                <td class="actions"><a class="btn small" href="{{ route('admin.users.edit', $user) }}">Ubah</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      {{ $users->links('admin.pagination') }}
    </div>
  </div>
</x-layouts.panel>
