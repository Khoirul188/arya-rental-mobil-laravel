<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CarRequest;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Category;
use App\Support\CarGallery;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CarController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $status = CarStatus::tryFrom($request->string('status')->toString());
        $category = $request->integer('kategori') ?: null;
        $trashed = $request->boolean('terhapus');

        return view('admin.cars.index', [
            'cars' => Car::with(['category', 'images'])
                ->when($trashed, fn ($q) => $q->onlyTrashed())
                ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('license_plate', 'like', "%{$search}%")))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($category, fn ($q) => $q->where('category_id', $category))
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'search' => $search,
            'status' => $status,
            'category' => $category,
            'trashed' => $trashed,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Car(['status' => CarStatus::Active, 'odometer' => 0, 'year' => now()->year, 'passenger_capacity' => 5]));
    }

    public function store(CarRequest $request): RedirectResponse
    {
        $car = DB::transaction(function () use ($request) {
            $data = $request->carData();
            $data['slug'] = Slug::unique(Car::withTrashed(), $data['name']);
            $car = Car::create($data);
            CarGallery::add($car, $request->file('photos', []));

            return $car;
        });

        return redirect()->route('admin.cars.edit', $car)->with('status', 'Mobil ditambahkan.');
    }

    public function edit(Car $car): View
    {
        return $this->form($car);
    }

    public function update(CarRequest $request, Car $car): RedirectResponse
    {
        // Slug tidak diubah agar alamat halaman mobil di website tetap sama.
        // Harga baru tidak mengubah booking lama, karena harga disalin ke tabel bookings.
        $data = $request->carData();

        // Odometer hanya diubah Admin (route ini khusus Admin), dan tidak saat mobil sedang disewa:
        // pada saat itu angkanya ditentukan oleh catatan serah terima dan pengembalian.
        if ((int) $data['odometer'] !== (int) $car->odometer
            && Booking::where('car_id', $car->id)->whereHas('handover')->whereDoesntHave('rentalReturn')
                ->where('booking_status', BookingStatus::Approved)->exists()) {
            return back()->withInput()->withErrors(['odometer' => 'Mobil sedang disewa, jadi odometernya belum bisa diubah. Angkanya diperbarui otomatis saat pengembalian dicatat.']);
        }

        $car->update($data);

        return redirect()->route('admin.cars.edit', $car)->with('status', 'Data mobil disimpan.');
    }

    public function destroy(Car $car): RedirectResponse
    {
        if ($car->bookings()->whereIn('booking_status', [BookingStatus::Pending, BookingStatus::Approved])->exists()) {
            return back()->withErrors(['car' => 'Mobil masih punya pemesanan berjalan. Ubah statusnya menjadi Nonaktif.']);
        }

        // Soft delete: riwayat transaksi tetap utuh dan mobil bisa dipulihkan.
        $car->delete();

        return redirect()->route('admin.cars.index')->with('status', "{$car->name} dihapus.");
    }

    public function restore(int $car): RedirectResponse
    {
        Car::onlyTrashed()->findOrFail($car)->restore();

        return redirect()->route('admin.cars.index')->with('status', 'Mobil dipulihkan.');
    }

    private function form(Car $car): View
    {
        return view('admin.cars.form', [
            'car' => $car,
            'categories' => Category::orderBy('name')->get(),
            'images' => $car->exists ? $car->images()->orderByDesc('is_primary')->orderBy('sort_order')->get() : collect(),
        ]);
    }
}
