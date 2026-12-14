<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExpenseCategory;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Expense;
use App\Services\ReportService;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Admin (expenses.manage) melihat semua. Staf berizin hanya melihat catatannya sendiri. */
class ExpenseController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        $period = Period::fromRequest($request);
        $query = Expense::whereBetween('expense_date', $reports->dates($period))
            ->when(! $request->user()->can('expenses.manage'), fn ($q) => $q->where('created_by', $request->user()->id));

        return view('expenses.index', [
            'period' => $period,
            'sum' => (int) (clone $query)->sum('amount'),
            'expenses' => $query->with(['car', 'creator'])->latest('expense_date')->latest('id')->paginate(15)->withQueryString(),
            'cars' => Car::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'car_id' => ['nullable', Rule::exists('cars', 'id')->whereNull('deleted_at')],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'required' => ':attribute wajib diisi.',
            'expense_date.before_or_equal' => 'Tanggal pengeluaran tidak boleh di masa depan.',
            'amount.integer' => 'Jumlah ditulis angka saja, tanpa titik.',
            'amount.min' => 'Jumlah harus lebih dari 0.',
            'proof.max' => 'Bukti maksimal 4 MB.',
        ], ['expense_date' => 'Tanggal', 'category' => 'Kategori', 'description' => 'Keterangan', 'amount' => 'Jumlah']);

        $path = null;
        if ($file = $request->file('proof')) {
            $path = $file->store('expense-proofs', 'local') ?: throw new RuntimeException('Bukti gagal disimpan.');
        }

        try {
            DB::transaction(fn () => Expense::create([
                ...collect($data)->except('proof')->all(),
                'proof_file' => $path,
                'created_by' => $request->user()->id,
            ]));
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return back()->with('status', 'Pengeluaran dicatat.');
    }

    public function proof(Request $request, Expense $expense): StreamedResponse
    {
        abort_unless($request->user()->can('expenses.manage') || $expense->created_by === $request->user()->id, 404);
        abort_unless($expense->proof_file && Storage::disk('local')->exists($expense->proof_file), 404);

        return Storage::disk('local')->response($expense->proof_file, null, [
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Disembunyikan dari laporan; baris dan buktinya tetap tersimpan. */
    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $expense->forceFill(['deleted_by' => $request->user()->id])->save();
        $expense->delete();

        return back()->with('status', 'Pengeluaran dihapus dari laporan.');
    }
}
