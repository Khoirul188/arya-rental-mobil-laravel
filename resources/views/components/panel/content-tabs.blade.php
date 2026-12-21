{{-- Tab pindah antar bagian Konten landing page (Promo, Testimoni, Ketentuan, FAQ). --}}
<nav class="tabs content-tabs" aria-label="Bagian konten">
  <a @class(['tab', 'active' => request()->routeIs('admin.promos.*')]) href="{{ route('admin.promos.index') }}">Promo</a>
  <a @class(['tab', 'active' => request()->routeIs('admin.testimonials.*')]) href="{{ route('admin.testimonials.index') }}">Testimoni</a>
  <a @class(['tab', 'active' => request()->routeIs('admin.terms.*')]) href="{{ route('admin.terms.edit') }}">Ketentuan</a>
  <a @class(['tab', 'active' => request()->routeIs('admin.faqs.*')]) href="{{ route('admin.faqs.index') }}">FAQ</a>
</nav>
