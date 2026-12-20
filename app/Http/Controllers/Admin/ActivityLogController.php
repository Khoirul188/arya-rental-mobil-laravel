<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Log aktivitas (SYS-02). Hanya dibaca: tidak ada tombol ubah atau hapus. */
class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'type' => ['nullable', 'in:'.implode(',', array_keys(Activity::GROUPS))],
            'user' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $logs = ActivityLog::with('user')
            ->when($filter['type'] ?? null, fn ($q, $type) => $q->where('action', 'like', $type.'.%'))
            ->when($filter['user'] ?? null, fn ($q, $user) => $q->where('user_id', $user))
            ->when($filter['q'] ?? null, fn ($q, $text) => $q->where('description', 'like', '%'.addcslashes($text, '%_\\').'%'))
            ->when($filter['from'] ?? null, fn ($q, $date) => $q->where('created_at', '>=', $date.' 00:00:00'))
            ->when($filter['to'] ?? null, fn ($q, $date) => $q->where('created_at', '<=', $date.' 23:59:59'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        // Satu query untuk tautan ke pemesanan, bukan satu query per baris.
        $bookings = Booking::withTrashed()->whereIn('id', $logs->where('subject_type', (new Booking)->getMorphClass())->pluck('subject_id'))
            ->pluck('id', 'id');

        return view('admin.activity.index', [
            'logs' => $logs,
            'filter' => $filter,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'bookings' => $bookings,
        ]);
    }
}
