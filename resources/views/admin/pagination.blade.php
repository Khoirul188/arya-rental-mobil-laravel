@if ($paginator->hasPages())
  <nav class="pager" aria-label="Halaman">
    @if ($paginator->onFirstPage())
      <span class="btn small ghost off">Sebelumnya</span>
    @else
      <a class="btn small ghost" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
    @endif
    <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())
      <a class="btn small ghost" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
    @else
      <span class="btn small ghost off">Berikutnya</span>
    @endif
  </nav>
@endif
