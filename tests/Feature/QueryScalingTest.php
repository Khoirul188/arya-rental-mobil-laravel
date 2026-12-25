<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PRD 12.2: tidak ada N+1. Jumlah query tiap halaman daftar tidak boleh bertambah
 * ketika datanya bertambah banyak.
 */
class QueryScalingTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(Carbon::parse('2027-01-10 08:00'));
    }

    private function grow(int $count): void
    {
        $cars = Car::pluck('id');

        for ($i = 0; $i < $count; $i++, $this->n++) {
            $customer = Customer::create(['name' => 'Pelanggan '.$this->n, 'phone' => '0812'.str_pad((string) $this->n, 8, '0', STR_PAD_LEFT), 'address' => 'Kudus']);
            $booking = Booking::forceCreate([
                'booking_code' => 'AR-T'.str_pad((string) $this->n, 5, '0', STR_PAD_LEFT), 'customer_id' => $customer->id,
                'car_id' => $cars[$this->n % $cars->count()], 'access_token' => bin2hex(random_bytes(16)), 'rental_type' => 'self_drive',
                'start_at' => now()->addDays(10 + $this->n * 3), 'end_at' => now()->addDays(12 + $this->n * 3), 'pickup_location' => 'G',
                'return_location' => 'G', 'total_days' => 2, 'price_per_day' => 300000, 'discount_amount' => 0, 'total_price' => 600000,
                'booking_status' => $this->n % 2 ? 'approved' : 'pending', 'payment_due_at' => now()->addDay(),
            ]);
            Payment::forceCreate([
                'booking_id' => $booking->id, 'payment_code' => 'PAY-T'.$this->n, 'payment_type' => 'down_payment', 'amount' => 180000,
                'payment_method' => 'cash', 'payment_date' => now(), 'payment_status' => $this->n % 3 ? 'verified' : 'pending',
            ]);
            \App\Support\Activity::record('booking.test', $booking, 'Uji '.$this->n, null);
        }
    }

    private function queries(User $user, string $url): int
    {
        $this->actingAs($user)->get($url)->assertSuccessful();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->get($url)->assertSuccessful();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    }

    public function test_jumlah_query_tidak_bertambah_saat_data_bertambah(): void
    {
        $admin = User::where('email', 'admin@aryarental.test')->firstOrFail();
        $owner = User::where('email', 'owner@aryarental.test')->firstOrFail();
        $pages = [
            [$admin, '/admin/dashboard'], [$admin, '/admin/pemesanan'], [$admin, '/admin/pelanggan'], [$admin, '/admin/pembayaran'],
            [$admin, '/admin/jadwal'], [$admin, '/admin/serah-terima'], [$admin, '/admin/log-aktivitas'], [$admin, '/admin/mobil'],
            [$admin, '/admin/pengeluaran'], [$owner, '/laporan'], [$owner, '/owner/dashboard'], [$admin, '/notifikasi'],
        ];

        $this->grow(4);
        $small = array_map(fn ($page) => $this->queries(...$page), $pages);
        $this->grow(30);
        $large = array_map(fn ($page) => $this->queries(...$page), $pages);

        $bad = [];

        foreach ($pages as $i => [, $url]) {
            if ($large[$i] > $small[$i] + 2) {
                $bad[] = "{$url}: {$small[$i]} query untuk 4 data, {$large[$i]} untuk 34 data";
            }
        }

        $this->assertSame([], $bad, "Kemungkinan N+1:\n".implode("\n", $bad));
    }

    public function test_halaman_daftar_memakai_paginasi(): void
    {
        $this->grow(60);
        $admin = User::where('email', 'admin@aryarental.test')->firstOrFail();

        foreach (['/admin/pemesanan' => 'AR-T00059', '/admin/pelanggan' => 'Pelanggan 59', '/admin/log-aktivitas' => 'Uji 59'] as $url => $oldest) {
            $page = $this->actingAs($admin)->get($url)->assertOk();
            $this->assertStringContainsString('page=2', (string) $page->getContent(), "{$url} tidak berpaginasi");
        }
    }
}
