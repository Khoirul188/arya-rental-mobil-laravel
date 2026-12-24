<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\CarStatus;
use App\Enums\RentalType;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/** Serah terima, pengembalian, denda, dan penyelesaian pemesanan. */
class RentalService
{
    /* Nilai awal di bawah ini asumsi. Admin bisa mengubahnya di menu Pengaturan. */
    public const DEFAULT_TOLERANCE_MINUTES = 60;

    public const DEFAULT_LATE_PERCENT = 10;

    public const DEFAULT_REQUIREMENT = 'full';

    public static function toleranceMinutes(): int
    {
        return (int) (self::setting('late_tolerance_minutes') ?? self::DEFAULT_TOLERANCE_MINUTES);
    }

    public static function latePercent(): int
    {
        return (int) (self::setting('late_fee_percent') ?? self::DEFAULT_LATE_PERCENT);
    }

    /** Apakah lepas kunci wajib menitipkan jaminan. */
    public static function guaranteeRequired(): bool
    {
        return self::setting('guarantee_required') === '1';
    }

    /** 'full' = lunas sebelum mobil diambil, 'dp' = cukup DP. */
    public static function handoverRequirement(): string
    {
        return self::setting('handover_requirement') ?? self::DEFAULT_REQUIREMENT;
    }

    /**
     * Lewat toleransi, seluruh keterlambatan dihitung per jam (dibulatkan ke atas).
     * Tiap 24 jam, dan sisa jamnya, paling mahal sebesar tarif satu hari.
     *
     * @return array{minutes:int, fee:int}
     */
    public static function lateness(Booking $booking, Carbon $returned): array
    {
        $minutes = max(0, (int) floor($booking->end_at->diffInMinutes($returned)));

        if ($minutes <= self::toleranceMinutes()) {
            return ['minutes' => $minutes, 'fee' => 0];
        }

        $daily = (int) $booking->price_per_day + (int) $booking->driver_fee_per_day;
        $hours = (int) ceil($minutes / 60);
        $hourly = (int) ceil($daily * self::latePercent() / 100);

        return ['minutes' => $minutes, 'fee' => intdiv($hours, 24) * $daily + min($daily, ($hours % 24) * $hourly)];
    }

    /** Alasan mobil belum boleh diserahkan. Null berarti boleh. */
    public static function handoverBlocker(Booking $booking): ?string
    {
        if ($booking->booking_status !== BookingStatus::Approved) {
            return 'Hanya pemesanan yang disetujui yang bisa diserahterimakan.';
        }

        // PRD 9.2: layanan dengan sopir butuh penugasan sebelum perjalanan.
        if ($booking->rental_type === RentalType::WithDriver
            && ! $booking->driverAssignments()->whereIn('task_status', DriverService::ACTIVE)->exists()) {
            return 'Tugaskan sopir dulu di bagian Sopir.';
        }

        $summary = PaymentService::summary($booking);

        if (self::handoverRequirement() === 'dp' && $summary['net'] < $summary['dp']) {
            return 'DP minimal Rp'.number_format($summary['dp'], 0, ',', '.').' belum diterima.';
        }

        if (self::handoverRequirement() !== 'dp' && $summary['remaining'] > 0) {
            return 'Belum lunas. Sisa tagihan Rp'.number_format($summary['remaining'], 0, ',', '.').'.';
        }

        return null;
    }

    /** @param  array<string, mixed>  $data  hasil validasi */
    public function handover(Booking $booking, User $staff, array $data, UploadedFile $photo): void
    {
        $this->withPhoto($booking, $photo, function (Booking $booking, Car $car, string $path) use ($staff, $data) {
            if ($booking->handover()->exists()) {
                $this->refuse('Serah terima sudah dicatat.');
            }

            if ($reason = self::handoverBlocker($booking)) {
                $this->refuse($reason);
            }

            $date = Carbon::parse($data['handover_date']);

            $early = \App\Support\RentalPolicy::earlyPickupMinutes();

            if ($date->lt($booking->start_at->copy()->subMinutes($early)) || $date->gte($booking->end_at)) {
                $this->refuse('Serah terima paling cepat '.\App\Support\RentalPolicy::human($early).' sebelum jadwal mulai, dan harus sebelum jadwal selesai.');
            }

            if ($car->trashed() || $car->status !== CarStatus::Active) {
                $this->refuse('Mobil sedang tidak aktif.');
            }

            $stillOut = Booking::where('car_id', $car->id)->whereKeyNot($booking->id)
                ->whereHas('handover')->whereDoesntHave('rentalReturn')->exists();

            if ($stillOut) {
                $this->refuse('Mobil belum dikembalikan oleh penyewa sebelumnya.');
            }

            if (! $car->isAvailableBetween($date, $booking->end_at, $booking->id)) {
                $this->refuse('Jam serah terima bentrok dengan jadwal lain mobil ini.');
            }

            if ($data['odometer'] < $car->odometer) {
                $this->refuse('Odometer tidak boleh lebih kecil dari odometer mobil ('.number_format($car->odometer, 0, ',', '.').' km). Jika angka mobil keliru, minta Admin memperbaikinya di data mobil.');
            }

            $guarantee = $data['guarantee_type'] ?? 'none';

            if ($booking->rental_type !== RentalType::SelfDrive) {
                $guarantee = 'none';
            } elseif ($guarantee === 'none' && self::guaranteeRequired()) {
                $this->refuse('Jaminan wajib untuk lepas kunci. Pilih jenis jaminan yang dititipkan pelanggan.');
            }

            $booking->handover()->create([
                'guarantee_type' => $guarantee,
                'guarantee_value' => $guarantee === 'none' ? null : ($data['guarantee_value'] ?? null),
                'guarantee_note' => $guarantee === 'none' ? null : ($data['guarantee_note'] ?? null),
                'staff_id' => $staff->id,
                'handover_date' => $date,
                'odometer' => $data['odometer'],
                'fuel_level' => $data['fuel_level'],
                'condition_notes' => $data['condition_notes'] ?? null,
                'handover_photo' => $path,
            ]);
            $this->inspect($booking, $staff, 'handover', $date, 'good', $data['condition_notes'] ?? null, $path);
        });
    }

    /** @param  array<string, mixed>  $data  hasil validasi */
    public function returnCar(Booking $booking, User $staff, array $data, UploadedFile $photo): void
    {
        $this->withPhoto($booking, $photo, function (Booking $booking, Car $car, string $path) use ($staff, $data) {
            $handover = $booking->handover;

            if ($booking->booking_status !== BookingStatus::Approved || ! $handover) {
                $this->refuse('Mobil belum diserahterimakan.');
            }

            if ($booking->rentalReturn()->exists()) {
                $this->refuse('Pengembalian sudah dicatat.');
            }

            $date = Carbon::parse($data['return_date']);

            if ($date->lt($handover->handover_date)) {
                $this->refuse('Waktu kembali tidak boleh sebelum waktu serah terima.');
            }

            // PRD 9.4
            if ($data['odometer'] < $handover->odometer) {
                $this->refuse('Odometer kembali tidak boleh lebih kecil dari '.number_format($handover->odometer, 0, ',', '.').' km.');
            }

            $late = self::lateness($booking, $date);
            $lateFee = empty($data['waive_late']) ? $late['fee'] : 0;
            $damage = (int) ($data['damage_fee'] ?? 0);
            $other = (int) ($data['additional_fee'] ?? 0);
            $outstation = (int) ($data['outstation_fee'] ?? 0);
            $fuelFee = (int) ($data['fuel_fee'] ?? 0);
            $toll = (int) ($data['toll_fee'] ?? 0);

            $booking->rentalReturn()->create([
                'staff_id' => $staff->id,
                'return_date' => $date,
                'odometer' => $data['odometer'],
                'fuel_level' => $data['fuel_level'],
                'late_minutes' => $late['minutes'],
                'late_fee' => $lateFee,
                'damage_fee' => $damage,
                'outstation_fee' => $outstation,
                'fuel_fee' => $fuelFee,
                'toll_fee' => $toll,
                'additional_fee' => $other,
                'total_additional_fee' => $lateFee + $damage + $outstation + $fuelFee + $toll + $other,
                'condition_notes' => $data['condition_notes'] ?? null,
                'return_photo' => $path,
            ]);
            $this->inspect($booking, $staff, 'return', $date, $data['condition'], $data['condition_notes'] ?? null, $path);

            // Odometer mobil mengikuti angka akhir. Disimpan tanpa log: ini bagian dari pengembalian, bukan ubah manual.
            $car->forceFill(['odometer' => max((int) $car->odometer, (int) $data['odometer'])])->saveQuietly();

            DriverService::release($booking, true);

            // Mobil yang perlu perbaikan tidak ditawarkan sampai Admin mengaktifkannya lagi (PRD 9.4).
            if ($data['condition'] === 'needs_repair') {
                $car->update(['status' => CarStatus::Maintenance]);
            }
        });
    }

    /** Pemesanan selesai hanya jika mobil sudah kembali dan tagihan lunas (PRD 9.4). */
    public function complete(Booking $booking, User $admin): void
    {
        DB::transaction(function () use ($booking, $admin) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->booking_status !== BookingStatus::Approved || ! $locked->rentalReturn()->exists()) {
                $this->refuse('Pemesanan belum bisa diselesaikan: mobil belum dikembalikan atau sudah selesai.');
            }

            if ($locked->handover?->guaranteeHeld()) {
                $this->refuse('Jaminan pelanggan ('.$locked->handover->guaranteeLabel().') belum dikembalikan. Kembalikan dulu, lalu selesaikan.');
            }

            if (PaymentService::summary($locked)['remaining'] > 0 || PaymentService::hasPending($locked)) {
                $this->refuse('Selesaikan dulu sisa tagihan dan bukti yang menunggu.');
            }

            $locked->update(['booking_status' => BookingStatus::Completed]);
            $locked->statusHistories()->create([
                'changed_by' => $admin->id,
                'old_status' => BookingStatus::Approved->value,
                'new_status' => BookingStatus::Completed->value,
            ]);
        });
    }

    /**
     * Rencana penyelesaian jaminan. Uang tunai dipotong dulu untuk sisa tagihan
     * (denda, kerusakan, biaya lain), sisanya dikembalikan ke pelanggan.
     *
     * @return array{deduct:int, refund:int, remaining_after:int}
     */
    public static function guaranteeSettlement(Booking $booking): array
    {
        $remaining = PaymentService::summary($booking)['remaining'];
        $value = (int) $booking->handover?->guarantee_value;
        $cash = $booking->handover?->guarantee_type === 'cash';
        $deduct = $cash ? min($value, $remaining) : 0;

        return ['deduct' => $deduct, 'refund' => $cash ? $value - $deduct : 0, 'remaining_after' => $remaining - $deduct];
    }

    /**
     * Menyelesaikan jaminan setelah mobil kembali. Jaminan tunai otomatis dipotong untuk
     * sisa tagihan. Jaminan lain (motor, kartu) baru bisa dikembalikan jika tagihan lunas.
     *
     * @return array{deduct:int, refund:int, remaining_after:int}
     */
    public function returnGuarantee(Booking $booking, User $staff): array
    {
        return DB::transaction(function () use ($booking, $staff) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $handover = $locked->handover;

            if (! $handover?->guaranteeHeld()) {
                $this->refuse('Tidak ada jaminan yang sedang ditahan.');
            }

            if (! $locked->rentalReturn()->exists()) {
                $this->refuse('Jaminan baru bisa diselesaikan setelah mobil kembali.');
            }

            if (PaymentService::hasPending($locked)) {
                $this->refuse('Ada bukti pembayaran yang menunggu verifikasi. Proses dulu agar tidak tercatat dua kali.');
            }

            $plan = self::guaranteeSettlement($locked);

            if ($handover->guarantee_type !== 'cash' && $plan['remaining_after'] > 0) {
                $this->refuse('Masih ada sisa tagihan. Selesaikan dulu sebelum jaminan dikembalikan.');
            }

            if ($plan['deduct'] > 0) {
                app(PaymentService::class)->deductGuarantee($locked, $staff, $plan['deduct']);
            }

            $handover->update([
                'guarantee_deducted' => $plan['deduct'],
                'guarantee_returned_at' => now(),
                'guarantee_returned_by' => $staff->id,
            ]);

            $rupiah = fn (int $n) => 'Rp'.number_format($n, 0, ',', '.');
            $locked->statusHistories()->create([
                'changed_by' => $staff->id,
                'old_status' => $locked->booking_status->value,
                'new_status' => $locked->booking_status->value,
                'description' => $handover->guarantee_type === 'cash'
                    ? 'Jaminan '.$rupiah((int) $handover->guarantee_value).' diselesaikan: dipotong '.$rupiah($plan['deduct']).', dikembalikan tunai '.$rupiah($plan['refund'])
                    : 'Jaminan dikembalikan: '.$handover->guaranteeLabel(),
            ]);

            return $plan;
        });
    }

    /** Mengunci mobil lalu booking, menyimpan foto, dan membuang foto jika gagal. */
    private function withPhoto(Booking $booking, UploadedFile $photo, callable $work): void
    {
        $path = null;

        try {
            DB::transaction(function () use ($booking, $photo, $work, &$path) {
                $car = Car::withTrashed()->whereKey($booking->car_id)->lockForUpdate()->firstOrFail();
                $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                $path = $photo->store('rental-photos/'.$locked->id, 'local') ?: throw new RuntimeException('Foto gagal disimpan.');

                $work($locked, $car, $path);
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $error;
        }
    }

    private function inspect(Booking $booking, User $staff, string $type, Carbon $date, string $condition, ?string $notes, string $photo): void
    {
        $booking->inspections()->create([
            'car_id' => $booking->car_id,
            'inspection_type' => $type,
            'inspected_by' => $staff->id,
            'inspection_date' => $date,
            'condition_status' => $condition,
            'notes' => $notes,
            'photo' => $photo,
        ]);
    }

    private static function setting(string $key): ?string
    {
        $value = Setting::where('key', $key)->value('value');

        return $value === null || $value === '' ? null : $value;
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['rental' => $message]);
    }
}
