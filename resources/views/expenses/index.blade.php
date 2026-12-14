@php $rupiah = fn ($n) => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.'); @endphp
<x-layouts.panel title="Pengeluaran">
  <div class="page">
    <header class="page-head">
      <div><h1>Pengeluaran</h1><p>{{ auth()->user()->can('expenses.manage') ? 'Semua biaya operasional.' : 'Biaya yang Anda catat.' }}</p></div>
    </header>

    <form class="panel form" method="POST" action="{{ route('admin.expenses.store') }}" enctype="multipart/form-data">
      @csrf
      <label>Tanggal<input type="date" name="expense_date" value="{{ old('expense_date', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required></label>
      <label>Kategori
        <select name="category" required>
          <option value="">Pilih kategori</option>
          @foreach (\App\Enums\ExpenseCategory::cases() as $item)
            <option value="{{ $item->value }}" @selected(old('category') === $item->value)>{{ $item->label() }}</option>
          @endforeach
        </select></label>
      <label>Mobil (kosongkan jika biaya umum)
        <select name="car_id">
          <option value="">Umum</option>
          @foreach ($cars as $car)
            <option value="{{ $car->id }}" @selected(old('car_id') == $car->id)>{{ $car->name }} ({{ $car->license_plate }})</option>
          @endforeach
        </select></label>
      <label>Jumlah (Rp)<input type="number" name="amount" value="{{ old('amount') }}" min="1" step="1" inputmode="numeric" required></label>
      <label>Keterangan<input type="text" name="description" value="{{ old('description') }}" maxlength="500" required></label>
      <label>Foto nota (opsional)<input type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" data-shrink></label>
      <div class="full"><button class="btn">Catat Pengeluaran</button></div>
    </form>

    <div class="panel">
      <div class="panel-head"><h2>Daftar</h2><b>{{ $rupiah($sum) }}</b></div>
      @include('reports.period', ['action' => route('admin.expenses.index')])
      <div class="table-wrap">
        <table>
          <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th>Jumlah</th><th><span class="sr">Aksi</span></th></tr></thead>
          <tbody>
            @forelse ($expenses as $expense)
              <tr>
                <td data-label="Tanggal">{{ $expense->expense_date->format('d/m/Y') }}</td>
                <td data-label="Kategori"><span>{{ $expense->category->label() }}<br><small class="muted">{{ $expense->car?->name ?? 'Umum' }}</small></span></td>
                <td data-label="Keterangan"><span>{{ $expense->description }}<br><small class="muted">oleh {{ $expense->creator->name }}</small></span></td>
                <td data-label="Jumlah">{{ $rupiah($expense->amount) }}</td>
                <td class="actions">
                  @if ($expense->proof_file)<a class="link" href="{{ route('admin.expenses.proof', $expense) }}" target="_blank" rel="noopener">Nota</a>@endif
                  @can('expenses.manage')
                    <form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" data-confirm="Hapus pengeluaran {{ $rupiah($expense->amount) }} ini?">
                      @csrf @method('DELETE')<button class="btn small ghost">Hapus</button>
                    </form>
                  @endcan
                </td>
              </tr>
            @empty
              <tr><td colspan="5" class="empty">Belum ada pengeluaran pada periode ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $expenses->links('admin.pagination') }}
    </div>
  </div>
</x-layouts.panel>
