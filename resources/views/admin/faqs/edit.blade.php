<x-layouts.panel title="Ubah FAQ">
  <div class="page">
    <x-panel.content-tabs />
    <header class="page-head">
      <div><h1>Ubah FAQ</h1><p><a class="link" href="{{ route('admin.faqs.index') }}">&larr; Kembali</a></p></div>
    </header>

    <form class="panel form" method="POST" action="{{ route('admin.faqs.update', $faq) }}">
      @csrf @method('PUT')
      @include('admin.faqs.fields')
      <div class="full"><button class="btn">Simpan</button></div>
    </form>
  </div>
</x-layouts.panel>
