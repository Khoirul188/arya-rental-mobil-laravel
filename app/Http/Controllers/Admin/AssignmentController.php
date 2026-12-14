<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\DriverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function store(Request $request, Booking $booking, DriverService $drivers): RedirectResponse
    {
        $data = $request->validate([
            'driver_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], ['driver_id.required' => 'Pilih sopirnya.']);

        $drivers->assign($booking, (int) $data['driver_id'], $request->user(), $data['notes'] ?? null);

        return back()->with('status', 'Sopir ditugaskan. Beri tahu sopir lewat WhatsApp.');
    }
}
