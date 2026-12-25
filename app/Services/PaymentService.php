<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Booking;
use App\Models\Car;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Semua aturan uang ada di sini. Setiap perubahan mengunci baris booking
 * lebih dulu, sehingga dua orang tidak bisa memproses tagihan yang sama bersamaan.
 */
class PaymentService
{
    /** Persen DP jika Admin belum mengaturnya. Angka ini asumsi. */
    public const DEFAULT_DP_PERCENT = 30;

    public const DEFAULT_DUE_HOURS = 24;

    public static function dpPercent(): int
    {
        return (int) (Setting::read('dp_percent') ?: self::DEFAULT_DP_PERCENT);
    }

    public static function dueHours(): int
    {
        return (int) (Setting::read('payment_due_hours') ?: self::DEFAULT_DUE_HOURS);
    }

    /**
     * Batas bayar: lamanya diatur di Pengaturan, tetapi tidak melewati jadwal mulai
     * ditambah toleransi (bayar tunai di tempat), dan selalu memberi sisa waktu minimal 30 menit.
     */
    public static function dueAt(Booking $booking): \Illuminate\Support\Carbon
    {
        $limit = $booking->start_at->copy()->addMinutes(\App\Support\RentalPolicy::graceMinutes());

        return now()->addHours(self::dueHours())->min($limit)->max(now()->addMinutes(30));
    }

    public static function bankAccounts(): string
    {
        return (string) Setting::where('key', 'bank_accounts')->value('value');
    }

    /**
     * Sisa tagihan = total - pembayaran terverifikasi + pengembalian dana (PRD 9.3).
     * Total sudah termasuk denda dan biaya tambahan dari pengembalian mobil.
     *
     * @return array{rent:int, fees:int, total:int, paid:int, refunded:int, net:int, remaining:int, dp:int}
     */
    public static function summary(Booking $booking, bool $useLoaded = false): array
    {
        // $useLoaded: pakai relasi yang sudah dimuat (payments, rentalReturn) agar daftar panjang tidak
        // menjalankan query per baris. Hanya dipakai pemanggil yang baru memuat relasinya.
        $verified = $useLoaded
            ? $booking->payments->where('payment_status', PaymentStatus::Verified)
            : $booking->payments()->where('payment_status', PaymentStatus::Verified)->get();
        $refunded = (int) $verified->where('payment_type', PaymentType::Refund)->sum('amount');
        $paid = (int) $verified->sum('amount') - $refunded;
        $rent = (int) $booking->total_price;
        $fees = $useLoaded ? (int) $booking->rentalReturn?->total_additional_fee : (int) $booking->rentalReturn()->value('total_additional_fee');
        $total = $rent + $fees;

        return [
            'rent' => $rent,
            'fees' => $fees,
            'total' => $total,
            'paid' => $paid,
            'refunded' => $refunded,
            'net' => $paid - $refunded,
            'remaining' => max(0, $total - $paid + $refunded),
            // Dibulatkan ke atas per seribu rupiah.
            'dp' => min($rent, (int) ceil($rent * self::dpPercent() / 100 / 1000) * 1000),
        ];
    }

    /** Dana yang masih boleh dikembalikan. Pada pelanggan tidak datang, DP ditahan. */
    public static function refundable(Booking $booking): int
    {
        $summary = self::summary($booking);

        return $booking->booking_status === BookingStatus::NoShow
            ? max(0, $summary['net'] - $summary['dp'])
            : max(0, $summary['net']);
    }

    public static function hasPending(Booking $booking): bool
    {
        return $booking->payments()->where('payment_status', PaymentStatus::Pending)->exists();
    }

    /**
     * Pilihan yang boleh dibayar pelanggan. Nominal ditentukan server, bukan diketik pelanggan.
     *
     * @return array<string, int> [jenis pembayaran => nominal]
     */
    public static function options(Booking $booking): array
    {
        $summary = self::summary($booking);

        if ($booking->booking_status !== BookingStatus::Approved || $summary['remaining'] === 0 || self::hasPending($booking)) {
            return [];
        }

        if ($summary['net'] > 0) {
            return [PaymentType::Remaining->value => $summary['remaining']];
        }

        $options = $summary['dp'] < $summary['remaining'] ? [PaymentType::DownPayment->value => $summary['dp']] : [];

        return $options + [PaymentType::FullPayment->value => $summary['remaining']];
    }

    /** Pelanggan mengunggah bukti transfer. Statusnya menunggu verifikasi. */
    public function submitProof(Booking $booking, string $type, UploadedFile $proof): Payment
    {
        $this->expireOverdue();
        $path = null;

        try {
            return $this->locked($booking, function (Booking $booking) use ($type, $proof, &$path) {
                $options = self::options($booking);

                if (! isset($options[$type])) {
                    $this->refuse('Pembayaran ini tidak bisa diproses. Muat ulang halaman untuk melihat status terbaru.');
                }

                $path = $proof->store('payment-proofs/'.$booking->id, 'local') ?: throw new RuntimeException('Bukti gagal disimpan.');

                return $this->create($booking, PaymentType::from($type), $options[$type], PaymentMethod::BankTransfer, [
                    'proof_image' => $path,
                    'payment_status' => PaymentStatus::Pending,
                ]);
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $error;
        }
    }

    /** Admin mencatat uang yang sudah diterima, langsung terverifikasi. Transfer wajib disertai bukti. */
    public function record(Booking $booking, User $admin, int $amount, PaymentMethod $method, ?string $note, ?UploadedFile $proof = null): Payment
    {
        return $this->withProof($booking, $method, $proof, fn (Booking $booking, ?string $path) => $this->recordLocked($booking, $admin, $amount, $method, $note, $path));
    }

    public function refund(Booking $booking, User $admin, int $amount, PaymentMethod $method, ?string $note, ?UploadedFile $proof = null): Payment
    {
        return $this->withProof($booking, $method, $proof, function (Booking $booking, ?string $path) use ($admin, $amount, $method, $note) {
            if (! in_array($booking->booking_status, [BookingStatus::Cancelled, BookingStatus::Rejected, BookingStatus::Expired, BookingStatus::NoShow], true)) {
                $this->refuse('Batalkan pemesanannya dulu sebelum mengembalikan dana.');
            }

            if ($amount > self::refundable($booking)) {
                $this->refuse($booking->booking_status === BookingStatus::NoShow
                    ? 'Pelanggan tidak datang, jadi DP tidak dikembalikan. Yang bisa dikembalikan hanya kelebihan di atas DP.'
                    : 'Nominal melebihi dana yang sudah diterima.');
            }

            return $this->create($booking, PaymentType::Refund, $amount, $method, $this->verifiedBy($admin) + ['notes' => $note, 'proof_image' => $path]);
        });
    }

    /**
     * Uang jaminan tunai dipotong untuk melunasi tagihan. Dipanggil dari RentalService
     * yang sudah mengunci pemesanan, jadi tidak membuka kunci sendiri.
     */
    public function deductGuarantee(Booking $locked, User $staff, int $amount): Payment
    {
        return $this->create($locked, PaymentType::Remaining, $amount, PaymentMethod::Guarantee,
            $this->verifiedBy($staff) + ['notes' => 'Dipotong dari uang jaminan']);
    }

    /** Menyimpan bukti transfer ke disk privat, dan membuangnya lagi jika pencatatan gagal. */
    private function withProof(Booking $booking, PaymentMethod $method, ?UploadedFile $proof, callable $work): Payment
    {
        if ($method === PaymentMethod::BankTransfer && ! $proof) {
            $this->refuse('Transfer bank wajib disertai bukti.');
        }

        $path = null;

        try {
            return $this->locked($booking, function (Booking $booking) use ($method, $proof, $work, &$path) {
                if ($method === PaymentMethod::BankTransfer) {
                    $path = $proof->store('payment-proofs/'.$booking->id, 'local') ?: throw new RuntimeException('Bukti gagal disimpan.');
                }

                return $work($booking, $path);
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $error;
        }
    }

    private function recordLocked(Booking $booking, User $admin, int $amount, PaymentMethod $method, ?string $note, ?string $path): Payment
    {
        if ($booking->booking_status !== BookingStatus::Approved) {
            $this->refuse('Pembayaran hanya bisa dicatat untuk pemesanan yang disetujui.');
        }

        if (self::hasPending($booking)) {
            $this->refuse('Ada bukti yang menunggu verifikasi. Proses dulu agar tidak tercatat dua kali.');
        }

        $summary = self::summary($booking);

        if ($amount > $summary['remaining']) {
            $this->refuse('Nominal melebihi sisa tagihan (Rp'.number_format($summary['remaining'], 0, ',', '.').').');
        }

        $type = match (true) {
            $summary['net'] > 0 => PaymentType::Remaining,
            $amount === $summary['remaining'] => PaymentType::FullPayment,
            default => PaymentType::DownPayment,
        };

        return $this->create($booking, $type, $amount, $method, $this->verifiedBy($admin) + ['notes' => $note, 'proof_image' => $path]);
    }

    public function verify(Payment $payment, User $admin): void
    {
        $this->locked($payment->booking, function () use ($payment, $admin) {
            $this->pendingOrFail($payment)->update($this->verifiedBy($admin));
        });
    }

    public function reject(Payment $payment, User $admin, string $reason): void
    {
        $this->locked($payment->booking, function (Booking $booking) use ($payment, $admin, $reason) {
            $this->pendingOrFail($payment)->update([
                'payment_status' => PaymentStatus::Rejected,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'notes' => $reason,
            ]);

            // Belum ada uang masuk: beri waktu lagi untuk mengirim bukti yang benar.
            if ($booking->payment_due_at && self::summary($booking)['net'] === 0) {
                $extended = self::dueAt($booking);
                $booking->update(['payment_due_at' => $booking->payment_due_at->max($extended)]);
            }
        });
    }

    /**
     * Pemesanan disetujui yang lewat batas bayar tanpa uang masuk dan tanpa bukti
     * menunggu menjadi kedaluwarsa, sehingga jadwal mobil bebas lagi.
     */
    public function expireOverdue(): int
    {
        $overdue = Booking::where('booking_status', BookingStatus::Approved)
            ->where('payment_due_at', '<', now())
            ->whereDoesntHave('payments', fn ($q) => $q->where('payment_status', PaymentStatus::Pending))
            ->get();

        $expired = 0;

        foreach ($overdue as $candidate) {
            $expired += DB::transaction(function () use ($candidate) {
                // Urutan kunci sama dengan BookingService: mobil dulu, baru booking.
                Car::withTrashed()->whereKey($candidate->car_id)->lockForUpdate()->first();
                $booking = Booking::whereKey($candidate->id)->lockForUpdate()->firstOrFail();

                // Dibaca ulang: bisa saja baru dibayar atau sudah diproses.
                if ($booking->booking_status !== BookingStatus::Approved || ! $booking->payment_due_at?->isPast()
                    || self::hasPending($booking) || self::summary($booking)['net'] > 0) {
                    return 0;
                }

                $booking->update(['booking_status' => BookingStatus::Expired]);
                DriverService::release($booking, false);
                $booking->statusHistories()->create([
                    'old_status' => BookingStatus::Approved->value,
                    'new_status' => BookingStatus::Expired->value,
                    'description' => 'Lewat batas pembayaran',
                ]);
                \App\Support\Notice::toPermission('bookings.approve', 'Pemesanan kedaluwarsa '.$booking->booking_code,
                    'Belum dibayar sampai batas waktu, jadwal mobil dibebaskan.', route('admin.bookings.show', $booking));

                return 1;
            });
        }

        return $expired;
    }

    private function locked(Booking $booking, callable $work): mixed
    {
        return DB::transaction(fn () => $work(Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail()));
    }

    /** Status dibaca ulang setelah booking dikunci: bisa saja sudah diproses pengguna lain. */
    private function pendingOrFail(Payment $payment): Payment
    {
        $fresh = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

        if ($fresh->payment_status !== PaymentStatus::Pending) {
            $this->refuse('Pembayaran ini sudah diproses.');
        }

        return $fresh;
    }

    /** @return array<string, mixed> */
    private function verifiedBy(User $admin): array
    {
        return ['payment_status' => PaymentStatus::Verified, 'verified_by' => $admin->id, 'verified_at' => now()];
    }

    /** @param  array<string, mixed>  $extra */
    private function create(Booking $booking, PaymentType $type, int $amount, PaymentMethod $method, array $extra): Payment
    {
        return $booking->payments()->create([
            'payment_code' => 'PAY-'.BookingService::randomCode(),
            'payment_type' => $type,
            'amount' => $amount,
            'payment_method' => $method,
            'payment_date' => now(),
        ] + $extra);
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
