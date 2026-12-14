<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\User;
use App\Services\DriverService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Jadwal 14 hari untuk mobil dan sopir. */
class ScheduleController extends Controller
{
    private const DAYS = 14;

    public function index(Request $request): View
    {
        $input = $request->string('mulai')->toString();
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $input) ? Carbon::parse($input)->startOfDay() : today();
        $days = collect(range(0, self::DAYS - 1))->map(fn ($i) => $from->copy()->addDays($i));
        $until = $from->copy()->addDays(self::DAYS);

        // Sewa yang belum kembali tetap ditampilkan walaupun jadwalnya sudah lewat.
        $bookings = Booking::with(['customer', 'rentalReturn', 'handover', 'driverAssignments'])
            ->whereIn('booking_status', [BookingStatus::Approved, BookingStatus::Completed])
            ->where('start_at', '<', $until)
            ->where(fn ($q) => $q->where('end_at', '>', $from)
                ->orWhere(fn ($late) => $late->whereHas('handover')->whereDoesntHave('rentalReturn')))
            ->orderBy('start_at')
            ->get()
            ->each(function (Booking $booking) {
                $returned = $booking->rentalReturn?->return_date;
                $late = $booking->handover && ! $returned && $booking->end_at->isPast();
                $booking->shown_until = $returned ?? ($late ? now() : $booking->end_at);
            });

        $rows = fn ($items) => $days->map(fn (Carbon $day) => $items->filter(
            fn (Booking $b) => $b->start_at < $day->copy()->addDay() && $b->shown_until > $day));

        $cars = Car::orderBy('name')->get()->map(fn (Car $car) => [
            'name' => $car->name,
            'note' => $car->license_plate.($car->status->value === 'active' ? '' : ' · '.$car->status->label()),
            'cells' => $rows($bookings->where('car_id', $car->id)),
        ]);

        $drivers = User::role(Role::Driver->value)->where('is_active', true)->orderBy('name')->get()->map(fn (User $driver) => [
            'name' => $driver->name,
            'note' => '',
            'cells' => $rows($bookings->filter(fn (Booking $b) => $b->driverAssignments->contains(
                fn ($a) => $a->driver_id === $driver->id && ! in_array($a->task_status->value, ['rejected', 'cancelled'], true)))),
        ]);

        return view('admin.schedule.index', ['days' => $days, 'from' => $from, 'groups' => ['Mobil' => $cars, 'Sopir' => $drivers]]);
    }
}
