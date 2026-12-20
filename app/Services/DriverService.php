<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Enums\BookingStatus;
use App\Enums\RentalType;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\DriverAssignment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Penugasan sopir dan status perjalanannya. */
class DriverService
{
    /** Status yang membuat sopir masih terikat pada tugas. */
    public const ACTIVE = [AssignmentStatus::Assigned, AssignmentStatus::Accepted, AssignmentStatus::OnTrip];

    /** Sopir yang akunnya aktif, profilnya aktif, SIM-nya berlaku, dan jadwalnya kosong. */
    public static function available(Booking $booking)
    {
        return User::role(Role::Driver->value)
            ->where('is_active', true)
            ->whereHas('driverProfile', fn ($q) => $q->where('status', 'active')
                ->whereDate('license_expires_at', '>=', $booking->end_at))
            ->whereDoesntHave('driverAssignments', fn ($q) => self::conflicting($q, $booking->start_at, $booking->end_at, $booking->id))
            ->orderBy('name')
            ->get();
    }

    /** Tugas lain yang bentrok: waktunya beririsan, atau lewat jadwal tetapi masih di jalan. */
    private static function conflicting(Builder $query, CarbonInterface $start, CarbonInterface $end, int $exceptBookingId): void
    {
        $query->whereIn('task_status', self::ACTIVE)
            ->where('booking_id', '!=', $exceptBookingId)
            ->whereHas('booking', fn ($booking) => $booking->where('booking_status', BookingStatus::Approved)
                ->where(fn ($q) => $q
                    ->where(fn ($overlap) => $overlap->where('start_at', '<', $end)->where('end_at', '>', $start))
                    ->orWhere(fn ($late) => $late->where('end_at', '<', now())->whereHas('handover')->whereDoesntHave('rentalReturn'))));
    }

    public function assign(Booking $booking, int $driverId, User $admin, ?string $notes): DriverAssignment
    {
        return DB::transaction(function () use ($booking, $driverId, $admin, $notes) {
            // Baris sopir dikunci (PRD 9.1), jadi dua Admin tidak bisa memberi sopir yang sama tugas bentrok.
            User::whereKey($driverId)->lockForUpdate()->first();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->booking_status !== BookingStatus::Approved || $locked->rental_type !== RentalType::WithDriver
                || $locked->rentalReturn()->exists()) {
                $this->refuse('Sopir hanya bisa ditugaskan pada pemesanan dengan sopir yang disetujui dan belum kembali.');
            }

            if (! self::available($locked)->contains('id', $driverId)) {
                $this->refuse('Sopir ini tidak tersedia: jadwalnya bentrok, akunnya nonaktif, atau SIM-nya habis sebelum sewa selesai.');
            }

            if ($locked->driverAssignments()->whereIn('task_status', self::ACTIVE)->where('driver_id', $driverId)->exists()) {
                $this->refuse('Sopir ini sudah ditugaskan.');
            }

            // Riwayat lama disimpan; hanya satu penugasan yang aktif.
            $locked->driverAssignments()->whereIn('task_status', self::ACTIVE)->update(['task_status' => AssignmentStatus::Cancelled]);

            $assignment = $locked->driverAssignments()->create([
                'driver_id' => $driverId,
                'assigned_by' => $admin->id,
                'assigned_at' => now(),
                'task_status' => AssignmentStatus::Assigned,
                'notes' => $notes,
            ]);

            \App\Support\Notice::toUser($driverId, 'Tugas baru '.$locked->booking_code,
                $locked->car->name.', '.$locked->start_at->format('d/m/Y H:i').' - '.$locked->end_at->format('d/m/Y H:i').'. Terima atau tolak tugas ini.',
                route('driver.dashboard'));

            return $assignment;
        });
    }

    public function accept(DriverAssignment $assignment): void
    {
        $this->move($assignment, AssignmentStatus::Assigned, AssignmentStatus::Accepted);
        $this->tellAdmins($assignment, 'Tugas diterima', 'menerima tugas');
    }

    public function reject(DriverAssignment $assignment, string $reason): void
    {
        $this->move($assignment, AssignmentStatus::Assigned, AssignmentStatus::Rejected, ['notes' => 'Alasan sopir: '.$reason]);
        $this->tellAdmins($assignment, 'Tugas ditolak sopir', 'menolak tugas (alasan: '.$reason.'). Tugaskan sopir lain');
    }

    public function start(DriverAssignment $assignment): void
    {
        $this->move($assignment, AssignmentStatus::Accepted, AssignmentStatus::OnTrip, check: function (Booking $booking) {
            if (! $booking->handover()->exists()) {
                $this->refuse('Mobil belum diserahterimakan. Hubungi Admin atau Staf.');
            }
        });
    }

    public function finish(DriverAssignment $assignment): void
    {
        $this->move($assignment, AssignmentStatus::OnTrip, AssignmentStatus::Completed);
    }

    /** Dipanggil saat mobil kembali, atau saat pemesanan batal dan kedaluwarsa. */
    public static function release(Booking $booking, bool $tripHappened): void
    {
        if ($tripHappened) {
            $booking->driverAssignments()->whereIn('task_status', [AssignmentStatus::Accepted, AssignmentStatus::OnTrip])
                ->update(['task_status' => AssignmentStatus::Completed]);
        }

        $booking->driverAssignments()->whereIn('task_status', self::ACTIVE)->update(['task_status' => AssignmentStatus::Cancelled]);
    }

    private function tellAdmins(DriverAssignment $assignment, string $title, string $what): void
    {
        $booking = $assignment->booking()->with('car')->first();

        \App\Support\Notice::toPermission('drivers.manage', $title.' '.$booking->booking_code,
            $assignment->driver->name.' '.$what.' untuk '.$booking->car->name.'.', route('admin.bookings.show', $booking));
    }

    private function move(DriverAssignment $assignment, AssignmentStatus $from, AssignmentStatus $to, array $extra = [], ?callable $check = null): void
    {
        DB::transaction(function () use ($assignment, $from, $to, $extra, $check) {
            $booking = Booking::whereKey($assignment->booking_id)->lockForUpdate()->firstOrFail();
            $fresh = DriverAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($fresh->task_status !== $from || $booking->booking_status !== BookingStatus::Approved) {
                $this->refuse('Status tugas sudah berubah. Muat ulang halaman.');
            }

            if ($check) {
                $check($booking);
            }

            $fresh->update(['task_status' => $to] + $extra);
        });
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['driver' => $message]);
    }
}
