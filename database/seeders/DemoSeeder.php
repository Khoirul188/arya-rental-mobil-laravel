<?php

namespace Database\Seeders;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Expense;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DriverService;
use App\Services\MaintenanceService;
use App\Services\PaymentService;
use App\Services\RentalService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk demo dan uji manual: sekitar 14 pemesanan dalam berbagai keadaan,
 * dibuat lewat service yang sama dengan aplikasi (jadi semua aturan, log, dan angka laporan ikut berlaku)
 * dengan tanggal yang diatur mundur. Jalankan:  php artisan db:seed --class=DemoSeeder
 * Hanya untuk lingkungan lokal. Data pelanggan di sini fiktif.
 */
class DemoSeeder extends Seeder
{
    private User $admin;

    private User $staff;

    private User $driver;

    private int $n = 0;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('DemoSeeder hanya untuk lingkungan lokal.');

            return;
        }

        if (Booking::exists()) {
            $this->command?->warn('Sudah ada pemesanan, data contoh tidak ditambahkan agar tidak dobel. Jalankan migrate:fresh --seed bila ingin mengulang.');

            return;
        }

        $this->call(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@aryarental.test')->firstOrFail();
        $this->staff = User::where('email', 'staff@aryarental.test')->firstOrFail();
        $this->driver = User::where('email', 'driver@aryarental.test')->firstOrFail();
        Auth::login($this->admin);

        $this->odometers();
        $this->settings();

        $today = now()->startOfDay();

        DB::transaction(function () use ($today) {
            // Urut menurut tanggal mulai supaya odometer dan jadwal tiap mobil maju bersama waktu.
            $this->lepasKunciSelesai($today->copy()->subDays(40), 'toyota-avanza-g', 'Budi Santoso', 2, 'cash');
            $this->denganSopirSelesai($today->copy()->subDays(34), 'toyota-innova-reborn', 'Siti Aminah', 3);
            $this->terlambat($today->copy()->subDays(28), 'honda-brio-satya', 'Agus Pratama');
            $this->biayaPerjalanan($today->copy()->subDays(21), 'honda-hr-v', 'Dewi Lestari');
            $this->transferBank($today->copy()->subDays(14), 'mitsubishi-pajero-sport', 'Rudi Hartono');
            $this->dibatalkanDenganRefund($today->copy()->subDays(12), 'toyota-fortuner', 'Lina Marlina');
            $this->ditolak($today->copy()->subDays(10), 'toyota-avanza-g', 'Eko Prasetyo');
            $this->tidakDatang($today->copy()->subDays(7), 'honda-brio-satya', 'Hendra Wijaya');
            $this->kedaluwarsa($today->copy()->subDays(6), 'toyota-innova-reborn', 'Maya Sari');
            $this->sedangDisewa($today->copy()->subDay(), 'toyota-avanza-g', 'Fajar Nugroho');
            $this->disetujuiDpSaja($today->copy()->addDays(3), 'honda-hr-v', 'Nur Hidayah');
            $this->disetujuiBelumBayar($today->copy()->addDays(5), 'mitsubishi-pajero-sport', 'Bambang Susilo');
            $this->menunggu($today->copy()->addDays(4), 'toyota-fortuner', 'Tika Rahayu', 'self_drive');
            $this->menunggu($today->copy()->addDays(7), 'toyota-innova-reborn', 'Wahyu Hidayat', 'with_driver');
            $this->perawatan();
            $this->pengeluaran($today);
        });

        Carbon::setTestNow();
        Auth::logout();
        $this->command?->info('Data contoh dibuat: '.Booking::count().' pemesanan, '.Expense::count().' pengeluaran.');
    }

    private function odometers(): void
    {
        foreach (['toyota-avanza-g' => 41200, 'toyota-innova-reborn' => 28800, 'honda-brio-satya' => 15400, 'honda-hr-v' => 22100, 'mitsubishi-pajero-sport' => 33600, 'toyota-fortuner' => 19900] as $slug => $km) {
            Car::where('slug', $slug)->update(['odometer' => $km]);
        }
    }

    private function settings(): void
    {
        \App\Models\Setting::updateOrCreate(['key' => 'driver_fee_per_day'], ['value' => '150000']);
        \App\Models\Setting::updateOrCreate(['key' => 'bank_accounts'], ['value' => "BCA 1234567890 a.n. Arya Rental\nBRI 0987654321 a.n. Arya Rental"]);
    }

    // ---- langkah dasar -------------------------------------------------------------

    private function photo(string $name = 'foto.jpg'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'demo');
        // JPEG 1x1 piksel yang valid.
        file_put_contents($path, base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='));

        return new UploadedFile($path, $name, 'image/jpeg', null, true);
    }

    private function book(Carbon $start, string $slug, string $name, string $type, int $days, ?Carbon $madeAt = null): Booking
    {
        Carbon::setTestNow($madeAt ?? $start->copy()->subDays(3)->setTime(10, 0));
        $this->n++;
        $data = [
            'name' => $name, 'phone' => '08'.(1200000000 + $this->n * 7919), 'address' => 'Kudus, Jawa Tengah', 'rental_type' => $type,
            'start_at' => $start->copy()->setTime(9, 0)->format('Y-m-d\TH:i'), 'end_at' => $start->copy()->setTime(9, 0)->addDays($days)->format('Y-m-d\TH:i'),
            'pickup_location' => $type === 'with_driver' ? 'Terminal Jati Kudus' : 'Garasi Arya Rental', 'return_location' => 'Garasi Arya Rental',
        ];

        if ($type === 'self_drive') {
            $data += ['ktp' => $this->photo('ktp.jpg'), 'sim' => $this->photo('sim.jpg')];
        }

        return app(BookingService::class)->create(Car::where('slug', $slug)->firstOrFail(), $data);
    }

    private function approve(Booking $booking, int $hoursAfterBooking = 3): Booking
    {
        Carbon::setTestNow($booking->created_at->copy()->addHours($hoursAfterBooking));
        app(BookingService::class)->approve($booking, $this->admin);

        return $booking->refresh();
    }

    private function pay(Booking $booking, int $amount, ?Carbon $at = null, PaymentMethod $method = PaymentMethod::Cash): void
    {
        Carbon::setTestNow($at ?? $booking->created_at->copy()->addHours(5));
        app(PaymentService::class)->record($booking, $this->admin, $amount, $method, null);
    }

    private function handover(Booking $booking, array $extra = []): void
    {
        Carbon::setTestNow($booking->start_at->copy()->addMinutes(10));
        $car = $booking->car()->first();
        app(RentalService::class)->handover($booking, $this->staff, $extra + [
            'handover_date' => now()->format('Y-m-d\TH:i'), 'odometer' => $car->odometer, 'fuel_level' => 8,
            'documents_checked' => 1, 'condition_notes' => null,
        ], $this->photo('serah.jpg'));
    }

    private function giveBack(Booking $booking, int $km, int $lateMinutes = 0, array $extra = []): void
    {
        Carbon::setTestNow($booking->end_at->copy()->addMinutes($lateMinutes));
        $handover = $booking->handover()->first();
        app(RentalService::class)->returnCar($booking, $this->staff, $extra + [
            'return_date' => now()->format('Y-m-d\TH:i'), 'odometer' => $handover->odometer + $km, 'fuel_level' => 7,
            'condition' => 'good', 'condition_notes' => null,
        ], $this->photo('kembali.jpg'));
    }

    private function settle(Booking $booking): void
    {
        $booking->refresh();
        $remaining = PaymentService::summary($booking)['remaining'];

        if ($remaining > 0 && $booking->handover?->guarantee_type !== 'cash') {
            $this->pay($booking, $remaining, now(), PaymentMethod::Cash);
        }

        if ($booking->handover?->guaranteeHeld()) {
            app(RentalService::class)->returnGuarantee($booking, $this->staff);
        }

        app(RentalService::class)->complete($booking->refresh(), $this->admin);
    }

    // ---- skenario ------------------------------------------------------------------

    private function lepasKunciSelesai(Carbon $start, string $slug, string $name, int $days, string $pay): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'self_drive', $days));
        $this->pay($booking, PaymentService::summary($booking)['dp'], $booking->created_at->copy()->addHours(4));
        $this->pay($booking, PaymentService::summary($booking)['remaining'], $start->copy()->setTime(8, 30));
        $this->handover($booking, ['guarantee_type' => 'cash', 'guarantee_value' => 300000]);
        $this->giveBack($booking->refresh(), 240 * $days);
        $this->settle($booking);
    }

    private function denganSopirSelesai(Carbon $start, string $slug, string $name, int $days): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'with_driver', $days));
        $this->pay($booking, (int) $booking->total_price, $booking->created_at->copy()->addHours(6));
        Carbon::setTestNow($booking->created_at->copy()->addHours(8));
        $task = app(DriverService::class)->assign($booking, $this->driver->id, $this->admin, 'Jemput di terminal');
        app(DriverService::class)->accept($task);
        $this->handover($booking);
        app(DriverService::class)->start($task->refresh());
        Carbon::setTestNow($booking->end_at->copy()->subHour());
        app(DriverService::class)->finish($task->refresh());
        $this->giveBack($booking->refresh(), 180 * $days);
        $this->settle($booking);
    }

    private function terlambat(Carbon $start, string $slug, string $name): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'self_drive', 1));
        $this->pay($booking, (int) $booking->total_price, $booking->created_at->copy()->addHours(4));
        $this->handover($booking, ['guarantee_type' => 'motorcycle', 'guarantee_note' => 'Honda Beat H 1234 AB, STNK dititip']);
        $this->giveBack($booking->refresh(), 310, 195, ['condition_notes' => 'Terlambat karena macet di tol']);
        $this->settle($booking);
    }

    private function biayaPerjalanan(Carbon $start, string $slug, string $name): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'self_drive', 4));
        $this->pay($booking, PaymentService::summary($booking)['dp'], $booking->created_at->copy()->addHours(4));
        $this->pay($booking, PaymentService::summary($booking)['remaining'], $start->copy()->setTime(8, 40));
        $this->handover($booking, ['guarantee_type' => 'cash', 'guarantee_value' => 500000]);
        $this->giveBack($booking->refresh(), 820, 0, [
            'outstation_fee' => 200000, 'fuel_fee' => 150000, 'toll_fee' => 95000, 'condition_notes' => 'Perjalanan ke Yogyakarta, BBM kembali 4/8',
        ]);
        $this->settle($booking);
    }

    private function transferBank(Carbon $start, string $slug, string $name): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'self_drive', 2));
        Carbon::setTestNow($booking->created_at->copy()->addHours(6));
        $payment = app(PaymentService::class)->submitProof($booking, 'full_payment', $this->photo('bukti.jpg'));
        Carbon::setTestNow($booking->created_at->copy()->addHours(7));
        app(PaymentService::class)->verify($payment, $this->admin);
        $this->handover($booking, ['guarantee_type' => 'id_card', 'guarantee_note' => 'KTP asli']);
        $this->giveBack($booking->refresh(), 275);
        $this->settle($booking);
    }

    private function dibatalkanDenganRefund(Carbon $start, string $slug, string $name): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'self_drive', 2));
        $this->pay($booking, PaymentService::summary($booking)['dp'], $booking->created_at->copy()->addHours(4));
        Carbon::setTestNow($booking->created_at->copy()->addDay());
        app(BookingService::class)->cancel($booking, $this->admin, 'Pelanggan membatalkan karena jadwal berubah');
        app(PaymentService::class)->refund($booking->refresh(), $this->admin, PaymentService::summary($booking)['net'], PaymentMethod::Cash, 'Refund DP penuh karena dibatalkan lebih awal');
    }

    private function ditolak(Carbon $start, string $slug, string $name): void
    {
        $booking = $this->book($start, $slug, $name, 'self_drive', 1);
        Carbon::setTestNow($booking->created_at->copy()->addHours(2));
        app(BookingService::class)->reject($booking, $this->admin, 'Foto SIM tidak terbaca, silakan ajukan ulang dengan foto yang jelas');
    }

    private function tidakDatang(Carbon $start, string $slug, string $name): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'self_drive', 2));
        $this->pay($booking, PaymentService::summary($booking)['dp'], $booking->created_at->copy()->addHours(4));
        Carbon::setTestNow($start->copy()->setTime(13, 0));
        app(BookingService::class)->noShow($booking, $this->staff, 'Sudah dihubungi lewat WhatsApp, tidak ada jawaban');
    }

    private function kedaluwarsa(Carbon $start, string $slug, string $name): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'self_drive', 2));
        Carbon::setTestNow($booking->payment_due_at->copy()->addMinutes(10));
        app(PaymentService::class)->expireOverdue();
    }

    private function sedangDisewa(Carbon $start, string $slug, string $name): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'self_drive', 2));
        $this->pay($booking, (int) $booking->total_price, $booking->created_at->copy()->addHours(4));
        $this->handover($booking, ['guarantee_type' => 'cash', 'guarantee_value' => 300000]);
    }

    private function disetujuiDpSaja(Carbon $start, string $slug, string $name): void
    {
        $booking = $this->approve($this->book($start, $slug, $name, 'self_drive', 2, now()->subHours(20)));
        $this->pay($booking, PaymentService::summary($booking)['dp'], now()->subHours(10));
    }

    private function disetujuiBelumBayar(Carbon $start, string $slug, string $name): void
    {
        $this->approve($this->book($start, $slug, $name, 'with_driver', 3, now()->subHours(6)), 1);
    }

    private function menunggu(Carbon $start, string $slug, string $name, string $type): void
    {
        $this->book($start, $slug, $name, $type, 2, now()->subHours(3));
    }

    private function perawatan(): void
    {
        $brio = Car::where('slug', 'honda-brio-satya')->firstOrFail();
        $service = app(MaintenanceService::class);

        Carbon::setTestNow(now()->subDays(20)->setTime(9, 0));
        $done = $service->schedule($brio, $this->admin, [
            'maintenance_type' => 'Ganti oli', 'description' => 'Ganti oli mesin dan filter', 'start_at' => now()->format('Y-m-d\TH:i'),
            'end_at' => now()->addHours(4)->format('Y-m-d\TH:i'), 'status' => 'in_progress',
        ]);
        Carbon::setTestNow(now()->addHours(4));
        $service->finish($done, $this->admin, now(), 450000, ExpenseCategory::Service);

        Carbon::setTestNow();
        $service->schedule(Car::where('slug', 'toyota-fortuner')->firstOrFail(), $this->admin, [
            'maintenance_type' => 'Servis rutin', 'description' => 'Servis 20.000 km', 'start_at' => now()->addDays(12)->setTime(8, 0)->format('Y-m-d\TH:i'),
            'end_at' => now()->addDays(12)->setTime(16, 0)->format('Y-m-d\TH:i'), 'status' => 'scheduled',
        ]);
    }

    private function pengeluaran(Carbon $today): void
    {
        $rows = [
            [38, ExpenseCategory::Fuel, 'toyota-avanza-g', 'BBM antar mobil', 120000], [33, ExpenseCategory::Driver, null, 'Uang makan sopir', 90000],
            [27, ExpenseCategory::Operational, null, 'Listrik dan air garasi', 410000], [22, ExpenseCategory::Repair, 'honda-hr-v', 'Ganti wiper dan lampu', 185000],
            [18, ExpenseCategory::Tax, 'toyota-fortuner', 'Pajak tahunan', 3200000], [13, ExpenseCategory::Operational, null, 'Cuci mobil bulanan', 600000],
            [9, ExpenseCategory::Fuel, 'mitsubishi-pajero-sport', 'BBM pengembalian', 250000], [4, ExpenseCategory::Other, null, 'Alat tulis dan printer', 175000],
        ];

        foreach ($rows as [$ago, $category, $slug, $text, $amount]) {
            Expense::create([
                'expense_date' => $today->copy()->subDays($ago)->toDateString(), 'category' => $category, 'description' => $text, 'amount' => $amount,
                'car_id' => $slug ? Car::where('slug', $slug)->value('id') : null, 'created_by' => $this->admin->id,
            ]);
        }
    }
}
