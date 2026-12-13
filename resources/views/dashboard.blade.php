<x-layouts.panel :title="'Dashboard '.$role->label()">
  <div class="page">
    <header class="page-head">
      <div><h1>Dashboard {{ $role->label() }}</h1><p>Selamat datang, {{ auth()->user()->name }}.</p></div>
    </header>
    <div class="panel"><p class="muted">Menu untuk peran ini dibuat pada tahap berikutnya.</p></div>
  </div>
</x-layouts.panel>
