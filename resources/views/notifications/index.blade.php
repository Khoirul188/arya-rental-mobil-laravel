<x-layouts.panel title="Pemberitahuan">
  <div class="page">
    <header class="page-head">
      <div><h1>Pemberitahuan</h1><p>Kabar penting untuk akun Anda.</p></div>
      @if (auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn small dark">Tandai semua dibaca</button></form>
      @endif
    </header>

    <div class="panel notices">
      @forelse ($notifications as $notification)
        <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
          @csrf
          <button @class(['notice', 'unread' => $notification->unread()])>
            <span><b>{{ $notification->data['title'] ?? 'Pemberitahuan' }}</b>@if ($notification->unread())<em>Baru</em>@endif</span>
            <span>{{ $notification->data['body'] ?? '' }}</span>
            <small class="muted">{{ $notification->created_at->locale('id')->diffForHumans() }}</small>
          </button>
        </form>
      @empty
        <p class="empty muted">Belum ada pemberitahuan.</p>
      @endforelse
      {{ $notifications->links('admin.pagination') }}
    </div>
  </div>
</x-layouts.panel>
