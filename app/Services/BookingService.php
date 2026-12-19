<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\RentalType;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class BookingService
{
    /** Tanpa 0/O dan 1/I agar kode mudah dibaca lewat telepon atau WhatsApp. */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Satu hari sewa = 24 jam, sisanya dibulatkan ke atas. */
    public static function days(Carbon $start, Carbon $end): int
    {
        return max(1, (int) ceil($start->diffInMinutes($end) / 1440));
    }

    /**
     * Menyimpan pengajuan dari website publik dengan status pending.
     *
     * @param  array<string, mixed>  $data  hasil validasi StoreBookingRequest
     */
    public function create(Car $car, array $data): Booking
    {
        app(PaymentService::class)->expireOverdue();
        $stored = [];

        try {
            return DB::transaction(function () use ($car, $data, &$stored) {
                // Baris mobil dikunci agar pengecekan jadwal tidak balapan dengan persetujuan Admin.
                $car = Car::whereKey($car->id)->lockForUpdate()->firstOrFail();
                $start = Carbon::parse($data['start_at']);
                $end = Carbon::parse($data['end_at']);

                if (! $car->isAvailableBetween($start, $end)) {
                    throw ValidationException::withMessages([
                        'start_at' => 'Mobil ini sudah terpakai pada jadwal tersebut. Pilih jadwal atau mobil lain.',
                    ]);
                }

                $type = RentalType::from($data['rental_type']);
                $days = self::days($start, $end);
                $driverFee = $type === RentalType::WithDriver
                    ? (int) Setting::where('key', 'driver_fee_per_day')->value('value')
                    : 0;

                // Data pelanggan lama tidak pernah ditimpa oleh isian form publik.
                $customer = Customer::firstOrCreate([
                    'phone' => $data['phone'],
                    'name' => $data['name'],
                    'address' => $data['address'],
                ]);

                // Harga disalin ke booking, jadi perubahan harga mobil tidak mengubahnya.
                $booking = Booking::create([
                    'booking_code' => $this->newCode(),
                    'access_token' => Str::random(64),
                    'customer_id' => $customer->id,
                    'car_id' => $car->id,
                    'rental_type' => $type,
                    'start_at' => $start,
                    'end_at' => $end,
                    'pickup_location' => $data['pickup_location'],
                    'return_location' => $data['return_location'],
                    'total_days' => $days,
                    'price_per_day' => $car->price_per_day,
                    'driver_fee_per_day' => $driverFee,
                    'driver_fee_total' => $driverFee * $days,
                    'total_price' => ($car->price_per_day + $driverFee) * $days,
                    'booking_status' => BookingStatus::Pending,
                ]);

                $this->log($booking, null, BookingStatus::Pending, null, 'Pengajuan dari website');

                // Disimpan di disk privat (storage/app/private), tidak bisa dibuka lewat URL publik.
                foreach (array_keys(BookingDocument::REQUIRED) as $document) {
                    if (isset($data[$document])) {
                        $path = $data[$document]->store('booking-documents/'.$booking->id, 'local');

                        if (! $path) {
                            throw new RuntimeException('Dokumen gagal disimpan.');
                        }

                        $stored[] = $path;
                        $booking->documents()->create(['document_type' => $document, 'file_path' => $path]);
                    }
                }

                return $booking;
            });
        } catch (Throwable $error) {
            // Transaksi dibatalkan, jadi berkasnya ikut dibuang.
            Storage::disk('local')->delete($stored);

            throw $error;
        }
    }

    public function approve(Booking $booking, User $admin): void
    {
        // Jadwal yang batas bayarnya sudah lewat tidak boleh menghalangi.
        app(PaymentService::class)->expireOverdue();

        $this->transition($booking, [BookingStatus::Pending], BookingStatus::Approved, $admin, null, function (Booking $booking, Car $car) use ($admin) {
            if ($car->trashed() || $car->status !== CarStatus::Active) {
                $this->refuse('Mobil sedang tidak aktif, jadi pemesanan tidak bisa disetujui.');
            }

            // Admin yang telat sedikit tidak membuat pelanggan harus memesan ulang.
            if ($booking->start_at->copy()->addMinutes(\App\Support\RentalPolicy::graceMinutes())->isPast()) {
                $this->refuse('Jadwal mulai sudah lewat. Tolak pengajuan ini atau minta pelanggan memesan ulang.');
            }

            if (! $car->isAvailableBetween($booking->start_at, $booking->end_at, $booking->id)) {
                $this->refuse('Jadwal bentrok dengan pemesanan lain yang sudah disetujui atau jadwal perawatan.');
            }

            if ($booking->rental_type === RentalType::SelfDrive) {
                $uploaded = $booking->documents()->pluck('document_type')->all();

                if (array_diff(array_keys(BookingDocument::REQUIRED), $uploaded)) {
                    $this->refuse('KTP dan SIM belum lengkap. Tolak pengajuan ini atau minta pelanggan memesan ulang.');
                }

                // Menyetujui berarti Admin sudah memeriksa dokumennya.
                $booking->documents()->update(['verification_status' => 'verified', 'verified_by' => $admin->id, 'verified_at' => now()]);
            }

            $booking->approved_by = $admin->id;
            $booking->approved_at = now();
            $booking->payment_due_at = PaymentService::dueAt($booking);
        });
    }

    public function reject(Booking $booking, User $admin, string $reason): void
    {
        $this->transition($booking, [BookingStatus::Pending], BookingStatus::Rejected, $admin, $reason);
    }

    public function cancel(Booking $booking, User $admin, string $reason): void
    {
        $this->transition($booking, [BookingStatus::Pending, BookingStatus::Approved], BookingStatus::Cancelled, $admin, $reason, function (Booking $booking) {
            if ($booking->handover()->exists()) {
                $this->refuse('Mobil sudah diserahkan, jadi pemesanan tidak bisa dibatalkan. Catat pengembaliannya.');
            }

            DriverService::release($booking, false);
        });
    }

    private function transition(Booking $booking, array $from, BookingStatus $to, User $admin, ?string $note, ?callable $check = null): void
    {
        DB::transaction(function () use ($booking, $from, $to, $admin, $note, $check) {
            // Urutan kunci selalu mobil dulu, baru booking.
            $car = Car::withTrashed()->whereKey($booking->car_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            // Status dibaca ulang: bisa saja sudah diproses pengguna lain.
            if (! in_array($locked->booking_status, $from, true)) {
                $this->refuse('Pemesanan ini sudah berstatus '.$locked->booking_status->label().'.');
            }

            if ($check) {
                $check($locked, $car);
            }

            $old = $locked->booking_status;
            $locked->booking_status = $to;
            $locked->save();

            $this->log($locked, $old, $to, $admin, $note);
        });
    }

    private function log(Booking $booking, ?BookingStatus $old, BookingStatus $new, ?User $user, ?string $note): void
    {
        $booking->statusHistories()->create([
            'changed_by' => $user?->id,
            'old_status' => $old?->value,
            'new_status' => $new->value,
            'description' => $note,
        ]);
    }

    private function newCode(): string
    {
        do {
            $code = 'AR-'.self::randomCode();
        } while (Booking::withTrashed()->where('booking_code', $code)->exists());

        return $code;
    }

    /** 8 karakter acak, dipakai untuk kode booking dan kode pembayaran. */
    public static function randomCode(): string
    {
        $code = '';

        for ($i = 0; $i < 8; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
        }

        return $code;
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['booking' => $message]);
    }
}
