<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Daftar pelanggan dan riwayat sewanya. Pelanggan dikenali dari nomor WhatsApp:
 * pemesanan dengan nomor yang sama dianggap satu orang, walau ejaan namanya berbeda.
 */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        // Satu baris per nomor telepon: data terbaru yang cocok dengan pencarian.
        $matching = Customer::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->selectRaw('max(id)')->groupBy('phone');

        $customers = Customer::whereIn('id', $matching)->orderBy('name')->paginate(15)->withQueryString();

        $stats = Booking::join('customers', 'customers.id', '=', 'bookings.customer_id')
            ->whereIn('customers.phone', $customers->pluck('phone'))
            ->selectRaw('customers.phone as phone, count(*) as total, max(bookings.start_at) as last_at')
            ->selectRaw("sum(case when bookings.booking_status = 'completed' then 1 else 0 end) as completed")
            ->groupBy('customers.phone')->get()->keyBy('phone');

        return view('admin.customers.index', ['customers' => $customers, 'stats' => $stats, 'search' => $search]);
    }

    public function show(Customer $customer): View
    {
        $same = Customer::where('phone', $customer->phone)->orderByDesc('id')->get();
        $ids = $same->pluck('id');

        $bookings = Booking::with(['car' => fn ($q) => $q->withTrashed()])
            ->whereIn('customer_id', $ids)->latest('start_at')->latest('id')
            ->paginate(10)->withQueryString();

        $counts = Booking::whereIn('customer_id', $ids)->selectRaw('booking_status, count(*) as total')->groupBy('booking_status')->pluck('total', 'booking_status');

        // Uang yang benar-benar diterima dari pelanggan ini (terverifikasi, dikurangi refund).
        $paid = Payment::whereIn('booking_id', Booking::whereIn('customer_id', $ids)->select('id'))
            ->where('payment_status', PaymentStatus::Verified)->get()
            ->sum(fn (Payment $p) => $p->payment_type === PaymentType::Refund ? -$p->amount : $p->amount);

        return view('admin.customers.show', [
            'customer' => $same->first(),
            'names' => $same->pluck('name')->unique()->values(),
            'bookings' => $bookings,
            'counts' => $counts,
            'paid' => (int) $paid,
            'since' => Carbon::parse($same->min('created_at')),
        ]);
    }
}
