<x-layouts.panel title="Ubah Testimoni">
  <div class="page">
    <x-panel.content-tabs />
    <header class="page-head">
      <div><h1>Ubah Testimoni</h1><p><a class="link" href="{{ route('admin.testimonials.index') }}">&larr; Kembali</a></p></div>
    </header>

    <form class="panel form" method="POST" enctype="multipart/form-data" action="{{ route('admin.testimonials.update', $testimonial) }}">
      @csrf @method('PUT')
      @include('admin.testimonials.fields')
      <div class="full"><button class="btn">Simpan</button></div>
    </form>
  </div>
</x-layouts.panel>
