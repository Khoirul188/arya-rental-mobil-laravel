<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Http\Requests\Admin\AdminBookingRequest;
use App\Models\Car;
use App\Enums\CarStatus;
use App\Services\BookingService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        app(PaymentService::class)->expireOverdue();

        $search = trim($request->string('q')->toString());
        $status = BookingStatus::tryFrom($request->string('status')->toString());

        return view('admin.bookings.index', [
            'bookings' => Booking::with(['customer', 'car' => fn ($q) => $q->withTrashed()])
                ->when($status, fn ($q) => $q->where('booking_status', $status))
                ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                    ->where('booking_code', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"))))
                ->latest()
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString(),
            'counts' => Booking::selectRaw('booking_status, count(*) as total')->groupBy('booking_status')->toBase()->pluck('total', 'booking_status'),
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.bookings.create', [
            'cars' => Car::where('status', CarStatus::Active)->orderBy('name')->get(),
            'sources' => AdminBookingRequest::SOURCES,
        ]);
    }

    /** Pemesanan atas nama pelanggan yang datang langsung atau menghubungi lewat WhatsApp/telepon. */
    public function store(AdminBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        $data = $request->validated();
        $car = Car::findOrFail($data['car_id']);
        $source = AdminBookingRequest::SOURCES[$data['source']];

        $booking = $bookings->create($car, $data, $request->user(), 'Dibuat oleh '.$request->user()->name.': '.$source);

        if (! $request->boolean('approve_now')) {
            return redirect()->route('admin.bookings.show', $booking)->with('status', 'Pemesanan dibuat dengan status menunggu. Periksa lalu setujui.');
        }

        try {
            $bookings->approve($booking, $request->user());
        } catch (ValidationException $error) {
            return redirect()->route('admin.bookings.show', $booking)
                ->with('status', 'Pemesanan dibuat, tetapi belum bisa disetujui: '.collect($error->errors())->flatten()->first());
        }

        return redirect()->route('admin.bookings.show', $booking)->with('status', 'Pemesanan dibuat dan disetujui. Beri tahu pelanggan lewat WhatsApp.');
    }

    public function extend(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        $data = $request->validate(
            ['new_end_at' => ['required', 'date_format:Y-m-d\TH:i']],
            ['new_end_at.required' => 'Isi jadwal selesai yang baru.', 'new_end_at.date_format' => 'Format jadwal selesai tidak valid.'],
        );

        $updated = $bookings->extend($booking, $request->user(), Carbon::createFromFormat('Y-m-d\TH:i', $data['new_end_at']));

        return back()->with('status', 'Sewa diperpanjang sampai '.$updated->end_at->format('d/m/Y H:i').'. Total baru Rp'.number_format($updated->total_price, 0, ',', '.').'. Beri tahu pelanggan tentang tambahan tagihannya.');
    }

    public function show(Booking $booking): View
    {
        app(PaymentService::class)->expireOverdue();
        $booking->refresh();

        $booking->load(['customer', 'car' => fn ($q) => $q->withTrashed(), 'statusHistories.changer', 'documents', 'payments.verifier', 'handover.staff', 'rentalReturn.staff', 'driverAssignments.driver']);

        // Pemesanan lain untuk mobil yang sama pada jadwal yang bertabrakan.
        $overlaps = Booking::with('customer')
            ->where('car_id', $booking->car_id)
            ->whereKeyNot($booking->id)
            ->whereIn('booking_status', [BookingStatus::Pending, BookingStatus::Approved])
            ->where('start_at', '<', $booking->end_at)
            ->where('end_at', '>', $booking->start_at)
            ->orderBy('start_at')
            ->get();

        return view('admin.bookings.show', ['booking' => $booking, 'overlaps' => $overlaps, 'summary' => PaymentService::summary($booking)]);
    }

    /** Foto KTP/SIM hanya bisa dibuka lewat sini, setelah login dan cek izin. */
    public function document(Booking $booking, BookingDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response($document->file_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        $bookings->approve($booking, $request->user());

        return back()->with('status', 'Pemesanan disetujui. Beri tahu pelanggan lewat WhatsApp.');
    }

    public function reject(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        $bookings->reject($booking, $request->user(), $this->reason($request));

        return back()->with('status', 'Pemesanan ditolak.');
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        $bookings->cancel($booking, $request->user(), $this->reason($request));

        return back()->with('status', 'Pemesanan dibatalkan.');
    }

    private function reason(Request $request): string
    {
        return $request->validate(
            ['reason' => ['required', 'string', 'max:500']],
            ['reason.required' => 'Tulis alasannya. Pelanggan bisa membacanya di halaman cek pemesanan.'],
        )['reason'];
    }
}
