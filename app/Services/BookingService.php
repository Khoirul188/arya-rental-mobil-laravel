<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\RentalType;
use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Promo;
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
    public function create(Car $car, array $data, ?User $actor = null, ?string $note = null): Booking
    {
        app(PaymentService::class)->expireOverdue();
        $stored = [];

        try {
            return DB::transaction(function () use ($car, $data, $actor, $note, &$stored) {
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

                // Diskon promo hanya untuk tarif mobil dan dihitung sekali saat pengajuan.
                $promo = null;
                $discount = 0;

                if (filled($data['promo_code'] ?? null)) {
                    $promo = Promo::findUsable($data['promo_code']);

                    if (! $promo) {
                        throw ValidationException::withMessages(['promo_code' => 'Kode promo tidak ditemukan atau sudah tidak berlaku.']);
                    }

                    $discount = $promo->discountFor((int) $car->price_per_day * $days);
                }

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
                    'discount_amount' => $discount,
                    'promo_id' => $promo?->id,
                    'promo_code' => $promo?->code,
                    'total_price' => ($car->price_per_day + $driverFee) * $days - $discount,
                    'booking_status' => BookingStatus::Pending,
                ]);

                $this->log($booking, null, BookingStatus::Pending, $actor, $note ?? 'Pengajuan dari website');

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

    /**
     * Memperpanjang sewa yang sedang berjalan. Harga dihitung ulang dari tarif yang
     * sudah tersimpan di pemesanan, jadi perubahan tarif mobil tidak ikut berpengaruh.
     */
    public function extend(Booking $booking, User $admin, Carbon $newEnd): Booking
    {
        // Urutan kunci: mobil, sopir, lalu booking (sama seperti penugasan sopir).
        $driverId = $booking->driverAssignments()->whereIn('task_status', DriverService::ACTIVE)->value('driver_id');

        return DB::transaction(function () use ($booking, $admin, $newEnd, $driverId) {
            $car = Car::withTrashed()->whereKey($booking->car_id)->lockForUpdate()->firstOrFail();

            if ($driverId) {
                User::whereKey($driverId)->lockForUpdate()->first();
            }

            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $old = $locked->end_at->copy();

            if ($locked->booking_status !== BookingStatus::Approved || $locked->rentalReturn()->exists()) {
                $this->refuse('Hanya pemesanan disetujui yang belum dikembalikan yang bisa diperpanjang.');
            }

            if ($newEnd->lte($old)) {
                $this->refuse('Jadwal selesai baru harus lebih akhir dari jadwal sekarang ('.$old->format('d/m/Y H:i').').');
            }

            if ($newEnd->gt($locked->start_at->copy()->addDays(90))) {
                $this->refuse('Lama sewa maksimal 90 hari.');
            }

            // Sudah telat lewat toleransi: catat pengembalian saja, denda dihitung otomatis.
            if ($locked->handover()->exists() && now()->gt($old->copy()->addMinutes(RentalService::toleranceMinutes()))) {
                $this->refuse('Sewa sudah melewati jadwal selesai. Catat pengembalian agar denda terlambat dihitung.');
            }

            if ($car->trashed() || $car->status !== CarStatus::Active) {
                $this->refuse('Mobil sedang tidak aktif, jadi sewa tidak bisa diperpanjang.');
            }

            if (! $car->isAvailableBetween($locked->start_at, $newEnd, $locked->id)) {
                $this->refuse('Mobil sudah dipesan atau dijadwalkan perawatan setelah '.$old->format('d/m/Y H:i').'. Sewa tidak bisa diperpanjang sampai '.$newEnd->format('d/m/Y H:i').'.');
            }

            if ($driverId) {
                $probe = $locked->replicate();
                $probe->id = $locked->id;
                $probe->end_at = $newEnd;

                if (! DriverService::available($probe)->contains('id', $driverId)) {
                    $this->refuse('Sopir yang ditugaskan tidak tersedia sampai jadwal baru (bentrok atau SIM habis). Ganti sopir dulu.');
                }
            }

            $days = self::days($locked->start_at, $newEnd);
            $before = (int) $locked->total_price;
            $locked->end_at = $newEnd;
            $locked->total_days = $days;
            $locked->driver_fee_total = (int) $locked->driver_fee_per_day * $days;
            $locked->total_price = max(0, ((int) $locked->price_per_day + (int) $locked->driver_fee_per_day) * $days - (int) $locked->discount_amount);
            $locked->save();

            $this->log($locked, BookingStatus::Approved, BookingStatus::Approved, $admin,
                'Diperpanjang dari '.$old->format('d/m/Y H:i').' ke '.$newEnd->format('d/m/Y H:i').' (tambah Rp'.number_format($locked->total_price - $before, 0, ',', '.').')');

            return $locked;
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

    /**
     * Pelanggan tidak datang mengambil mobil. Hanya setelah jadwal mulai lewat dan sebelum serah terima.
     * DP tidak dikembalikan; uang yang masuk melebihi DP boleh dikembalikan lewat menu Pembayaran.
     */
    public function noShow(Booking $booking, User $staff, ?string $note = null): void
    {
        $kept = min(PaymentService::summary($booking)['net'], PaymentService::summary($booking)['dp']);
        $description = 'Pelanggan tidak datang.'
            .($kept > 0 ? ' DP Rp'.number_format($kept, 0, ',', '.').' tidak dikembalikan.' : '')
            .($note ? ' '.$note : '');

        $this->transition($booking, [BookingStatus::Approved], BookingStatus::NoShow, $staff, $description, function (Booking $booking) {
            if ($booking->handover()->exists()) {
                $this->refuse('Mobil sudah diserahkan, jadi tidak bisa ditandai tidak datang.');
            }

            if ($booking->start_at->isFuture()) {
                $this->refuse('Jadwal mulai belum tiba ('.$booking->start_at->format('d/m/Y H:i').'). Tandai tidak datang setelah jadwal lewat, atau batalkan jika pelanggan membatalkan.');
            }

            if (PaymentService::hasPending($booking)) {
                $this->refuse('Masih ada bukti pembayaran yang menunggu diperiksa. Selesaikan dulu pemeriksaannya.');
            }

            DriverService::release($booking, false);
        });

        \App\Support\Notice::toPermission('bookings.approve', 'Pelanggan tidak datang '.$booking->booking_code,
            'Pemesanan ditandai tidak datang dan jadwal mobil dibebaskan.', route('admin.bookings.show', $booking));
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
