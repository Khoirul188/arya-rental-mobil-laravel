<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\CarMaintenance;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DriverAssignment;
use App\Models\Expense;
use App\Models\Faq;
use App\Models\Payment;
use App\Models\Promo;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Matriks hak akses: setiap route internal diuji untuk tamu dan kelima peran.
 * Tabel $expected ditulis tangan dari PRD bagian 6, bukan dibaca dari middleware,
 * sehingga tes gagal jika izin di route berbeda dari rancangan. Route baru yang belum
 * masuk tabel juga membuat tes gagal, jadi tidak ada route internal yang lolos tanpa dicek.
 */
class AccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN = ['admin'];
    private const OPS = ['admin', 'staff'];
    private const ALL = ['admin', 'staff', 'driver', 'owner'];

    /** Pola nama route => peran yang boleh. Peran lain harus 403, tamu dialihkan ke login. */
    private array $expected = [
        'admin.dashboard' => self::ADMIN,
        'admin.faqs.*' => self::ADMIN,
        'admin.terms.*' => self::ADMIN,
        'admin.promos.*' => self::ADMIN,
        'admin.testimonials.*' => self::ADMIN,
        'admin.settings.*' => self::ADMIN,
        'admin.users.*' => self::ADMIN,
        'admin.categories.*' => self::ADMIN,
        'admin.cars.*' => self::ADMIN,
        'admin.prices.*' => self::ADMIN,
        'admin.payments.*' => self::ADMIN,
        'admin.activity.*' => self::ADMIN,
        'admin.bookings.driver' => self::ADMIN,
        'admin.bookings.approve' => self::ADMIN,
        'admin.bookings.reject' => self::ADMIN,
        'admin.bookings.cancel' => self::ADMIN,
        'admin.bookings.document' => self::ADMIN,
        'admin.bookings.payments.store' => self::ADMIN,
        'admin.bookings.payments.refund' => self::ADMIN,
        'admin.schedule' => self::OPS,
        'admin.rentals.index' => self::OPS,
        'admin.customers.*' => self::OPS,
        'admin.bookings.index' => self::OPS,
        'admin.bookings.show' => self::OPS,
        'admin.bookings.create' => self::OPS,
        'admin.bookings.store' => self::OPS,
        'admin.bookings.extend' => self::OPS,
        'admin.bookings.invoice' => self::OPS,
        'admin.bookings.receipt' => self::OPS,
        'admin.bookings.handover' => self::OPS,
        'admin.bookings.photo' => self::OPS,
        'admin.bookings.no-show' => self::OPS,
        'admin.bookings.return' => self::OPS,
        'admin.bookings.guarantee' => self::OPS,
        'admin.bookings.complete' => self::OPS,
        // Pengeluaran: Admin selalu, Staf hanya jika diberi izin (di data uji Staf belum diberi).
        'admin.expenses.*' => self::ADMIN,
        'reports*' => ['admin', 'owner'],
        'driver.*' => ['driver'],
        'owner.dashboard' => ['owner'],
        'staff.dashboard' => ['staff'],
        'dashboard' => self::ALL,
        'notifications.*' => self::ALL,
    ];

    /** Route publik atau bawaan framework yang memang tanpa login. */
    private array $public = [
        'home', 'fleet', 'fleet.show', 'booking.store', 'booking.status', 'booking.check', 'booking.done',
        'booking.payment', 'booking.payment.store', 'booking.invoice', 'booking.receipt', 'login', 'login.store',
        'logout', 'password.request', 'password.email', 'password.reset', 'password.update', 'password.confirm', 'password.confirm.store', 'password.confirmation',
    ];

    private array $params = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->travelTo(Carbon::parse('2027-01-10 08:00'));
        $this->fixtures();
    }

    private function user(string $role): User
    {
        return User::where('email', "{$role}@aryarental.test")->firstOrFail();
    }

    private function book(string $type, string $phone, string $slug = 'toyota-avanza-g', string $start = '2027-01-12 09:00', string $end = '2027-01-14 09:00'): Booking
    {
        $this->post("/armada/{$slug}/pesan", [
            'name' => 'Budi', 'phone' => $phone, 'address' => 'Kudus', 'rental_type' => $type,
            'start_at' => str_replace(' ', 'T', $start), 'end_at' => str_replace(' ', 'T', $end),
            'pickup_location' => 'Garasi', 'return_location' => 'Garasi',
            'ktp' => UploadedFile::fake()->create('ktp.jpg', 10, 'image/jpeg'),
            'sim' => UploadedFile::fake()->create('sim.jpg', 10, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    private function fixtures(): void
    {
        $self = $this->book('self_drive', '081234567890');
        $withDriver = $this->book('with_driver', '081234567891', 'honda-hr-v');
        $admin = $this->user('admin');
        $this->actingAs($admin);
        $this->post("/admin/pemesanan/{$self->id}/setujui");
        $this->post("/admin/pemesanan/{$withDriver->id}/setujui");
        $this->post("/admin/pemesanan/{$self->id}/pembayaran", ['amount' => 100000, 'method' => 'cash']);

        $car = Car::firstOrFail();
        $image = CarImage::create(['car_id' => $car->id, 'image_path' => 'cars/x.jpg', 'is_primary' => false, 'sort_order' => 1]);
        $maintenance = CarMaintenance::create([
            'car_id' => $car->id, 'maintenance_type' => 'Servis', 'description' => 'x', 'start_at' => '2027-02-01 08:00',
            'end_at' => '2027-02-01 17:00', 'cost' => 0, 'status' => 'scheduled', 'created_by' => $admin->id,
        ]);
        $expense = Expense::create(['category' => 'fuel', 'description' => 'BBM', 'amount' => 1000, 'expense_date' => '2027-01-10', 'created_by' => $admin->id]);
        $payment = Payment::firstOrFail();
        $assignment = DriverAssignment::first() ?? DriverAssignment::create([
            'booking_id' => $withDriver->id, 'driver_id' => $this->user('driver')->id, 'assigned_by' => $admin->id,
            'assigned_at' => now(), 'task_status' => 'assigned',
        ]);

        $this->params = [
            'booking' => $self->id, 'car' => $car->id, 'category' => Category::firstOrFail()->id,
            'customer' => Customer::firstOrFail()->id, 'payment' => $payment->id, 'user' => $this->user('staff')->id,
            'image' => $image->id, 'maintenance' => $maintenance->id, 'expense' => $expense->id,
            'document' => $self->documents()->firstOrFail()->id, 'assignment' => $assignment->id,
            'faq' => Faq::query()->value('id') ?? Faq::create(['question' => 'Q', 'answer' => 'A', 'sort_order' => 1, 'is_published' => true])->id,
            'promo' => Promo::create(['code' => 'UJI', 'title' => 'Uji', 'discount_type' => 'percent', 'discount_value' => 10,
                'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'is_active' => true])->id,
            'testimonial' => Testimonial::create(['customer_name' => 'A', 'content' => 'B', 'rating' => 5, 'is_published' => true])->id,
            'kind' => 'serah', 'id' => '00000000-0000-0000-0000-000000000000',
        ];
        $this->post('/logout');
        auth()->forgetGuards();
    }

    private function allowedRoles(string $name): ?array
    {
        foreach ($this->expected as $pattern => $roles) {
            if ($pattern === $name || (str_ends_with($pattern, '*') && str_starts_with($name, rtrim($pattern, '*')))) {
                return $roles;
            }
        }

        return null;
    }

    /** @return list<array{string, \Illuminate\Routing\Route, string}> */
    private function routes(): array
    {
        $found = [];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();

            if (! $name || in_array($name, $this->public, true) || ! preg_match('/^(admin|driver|owner|staff|reports|dashboard|notifications)/', $name)) {
                continue;
            }

            $found[] = [$name, $route];
        }

        return $found;
    }

    private function url(\Illuminate\Routing\Route $route): string
    {
        $url = '/'.ltrim($route->uri(), '/');

        foreach ($route->parameterNames() as $parameter) {
            $this->assertArrayHasKey($parameter, $this->params, "Parameter route {$parameter} belum punya data uji.");
            $url = str_replace(['{'.$parameter.'}', '{'.$parameter.'?}'], (string) $this->params[$parameter], $url);
        }

        return $url;
    }

    public function test_setiap_route_internal_tercakup_oleh_tabel_hak_akses(): void
    {
        $missing = collect($this->routes())->filter(fn ($item) => $this->allowedRoles($item[0]) === null)->map(fn ($item) => $item[0])->all();

        $this->assertSame([], $missing, 'Route internal belum ada di tabel hak akses: '.implode(', ', $missing));
        $this->assertGreaterThan(70, count($this->routes()));
    }

    public function test_tamu_dialihkan_ke_login_di_semua_route_internal(): void
    {
        foreach ($this->routes() as [$name, $route]) {
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $response = $this->call($method === 'GET' ? 'GET' : $method, $this->url($route));
                $this->assertSame('/login', parse_url((string) $response->headers->get('Location'), PHP_URL_PATH), "{$method} {$name} untuk tamu: status {$response->status()}");
            }
        }
    }

    public function test_peran_tanpa_izin_ditolak_di_semua_route(): void
    {
        $failures = [];

        foreach (['admin', 'staff', 'driver', 'owner'] as $role) {
            $this->actingAs($this->user($role));

            foreach ($this->routes() as [$name, $route]) {
                $allowed = in_array($role, $this->allowedRoles($name), true);
                $method = in_array('GET', $route->methods(), true) ? 'GET' : array_values(array_diff($route->methods(), ['HEAD']))[0];

                // Aksi yang mengubah data hanya diuji untuk peran yang ditolak.
                if ($allowed && $method !== 'GET') {
                    continue;
                }

                $status = $this->call($method, $this->url($route))->getStatusCode();

                if ($allowed && ($status === 403 || $status >= 500)) {
                    $failures[] = "{$role} seharusnya boleh {$method} {$name}, status {$status}";
                }

                if (! $allowed && $status !== 403) {
                    $failures[] = "{$role} seharusnya ditolak {$method} {$name}, status {$status}";
                }
            }
        }

        $this->assertSame([], $failures, implode("\n", $failures));
    }
}
