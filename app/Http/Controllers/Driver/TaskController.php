<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\DriverAssignment;
use App\Services\DriverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Sopir hanya melihat dan mengubah tugas miliknya sendiri. */
class TaskController extends Controller
{
    public function __construct(private DriverService $drivers) {}

    public function index(Request $request): View
    {
        return view('driver.tasks', [
            'history' => false,
            'tasks' => $this->mine($request)->whereIn('task_status', DriverService::ACTIVE)->get()
                ->sortBy('booking.start_at'),
        ]);
    }

    public function history(Request $request): View
    {
        return view('driver.tasks', [
            'history' => true,
            'tasks' => $this->mine($request)->whereNotIn('task_status', DriverService::ACTIVE)->latest('id')->limit(50)->get(),
        ]);
    }

    public function accept(Request $request, DriverAssignment $assignment): RedirectResponse
    {
        $this->drivers->accept($this->own($request, $assignment));

        return back()->with('status', 'Tugas diterima.');
    }

    public function reject(Request $request, DriverAssignment $assignment): RedirectResponse
    {
        $this->own($request, $assignment);
        $reason = $request->validate(
            ['reason' => ['required', 'string', 'max:300']],
            ['reason.required' => 'Tulis alasan menolak agar Admin bisa mencari pengganti.'],
        )['reason'];

        $this->drivers->reject($assignment, $reason);

        return back()->with('status', 'Tugas ditolak.');
    }

    public function start(Request $request, DriverAssignment $assignment): RedirectResponse
    {
        $this->drivers->start($this->own($request, $assignment));

        return back()->with('status', 'Perjalanan dimulai. Hati-hati di jalan.');
    }

    public function finish(Request $request, DriverAssignment $assignment): RedirectResponse
    {
        $this->drivers->finish($this->own($request, $assignment));

        return back()->with('status', 'Perjalanan selesai.');
    }

    private function mine(Request $request)
    {
        return DriverAssignment::with(['booking.customer', 'booking.car' => fn ($q) => $q->withTrashed(), 'booking.handover'])
            ->where('driver_id', $request->user()->id);
    }

    /** Tugas sopir lain dianggap tidak ada. */
    private function own(Request $request, DriverAssignment $assignment): DriverAssignment
    {
        abort_unless($assignment->driver_id === $request->user()->id, 404);

        return $assignment;
    }
}
