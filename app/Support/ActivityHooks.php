<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\BookingStatusHistory;
use App\Models\CarMaintenance;
use App\Models\DriverAssignment;
use App\Models\Payment;
use App\Models\RentalHandover;
use App\Models\RentalReturn;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;

/**
 * Pencatatan log untuk proses bisnis yang tidak lewat CRUD biasa. Dipasang sebagai event model,
 * jadi service tidak perlu diubah satu per satu dan tidak ada jalur yang terlewat.
 */
class ActivityHooks
{
    public static function register(): void
    {
        // Setiap perubahan status pemesanan (setuju, tolak, batal, perpanjang, selesai, kedaluwarsa, jaminan).
        BookingStatusHistory::created(function (BookingStatusHistory $history) {
            $booking = $history->booking;
            $code = $booking?->booking_code ?? '#'.$history->booking_id;
            $note = $history->description ? ' - '.$history->description : '';
            $same = $history->old_status === $history->new_status;
            $new = BookingStatus::tryFrom($history->new_status)?->label() ?? $history->new_status;
            $old = $history->old_status ? (BookingStatus::tryFrom($history->old_status)?->label() ?? $history->old_status) : null;

            Activity::record(
                $same ? 'booking.updated' : 'booking.'.$history->new_status,
                $booking,
                $same ? 'Pemesanan '.$code.$note : 'Pemesanan '.$code.': '.($old ? $old.' → ' : '').$new.$note,
                $history->changed_by,
            );
        });

        Payment::created(function (Payment $payment) {
            $code = $payment->booking?->booking_code;
            $status = $payment->payment_status->label();

            Activity::record('payment.created', $payment,
                'Pembayaran '.$payment->payment_code.' ('.$payment->payment_type->label().', '.$payment->payment_method->label().') Rp'
                    .number_format((int) $payment->amount, 0, ',', '.').' untuk '.$code.': '.$status,
                $payment->verified_by);
        });

        Payment::updated(function (Payment $payment) {
            if ($payment->wasChanged('payment_status')) {
                $verdict = $payment->payment_status === PaymentStatus::Rejected ? 'rejected' : 'verified';

                Activity::record('payment.'.$verdict, $payment,
                    'Pembayaran '.$payment->payment_code.' untuk '.$payment->booking?->booking_code.': '.$payment->payment_status->label(),
                    $payment->verified_by);
            }
        });

        RentalHandover::created(function (RentalHandover $handover) {
            Activity::record('handover.created', $handover, 'Serah terima mobil untuk pemesanan '.$handover->booking?->booking_code, $handover->staff_id);
        });

        RentalReturn::created(function (RentalReturn $return) {
            $extra = (int) $return->total_additional_fee > 0 ? ' (biaya tambahan Rp'.number_format((int) $return->total_additional_fee, 0, ',', '.').')' : '';

            Activity::record('return.created', $return, 'Pengembalian mobil untuk pemesanan '.$return->booking?->booking_code.$extra, $return->staff_id);
        });

        DriverAssignment::created(function (DriverAssignment $assignment) {
            Activity::record('assignment.created', $assignment,
                'Menugaskan sopir '.$assignment->driver?->name.' pada pemesanan '.$assignment->booking?->booking_code, $assignment->assigned_by);
        });

        DriverAssignment::updated(function (DriverAssignment $assignment) {
            if ($assignment->wasChanged('task_status')) {
                Activity::record('assignment.updated', $assignment,
                    'Tugas '.$assignment->booking?->booking_code.' ('.$assignment->driver?->name.'): '.$assignment->task_status->label());
            }
        });

        CarMaintenance::created(function (CarMaintenance $maintenance) {
            Activity::record('maintenance.created', $maintenance, 'Menjadwalkan perawatan '.$maintenance->maintenance_type.' untuk '.$maintenance->car?->name, $maintenance->created_by);
        });

        CarMaintenance::updated(function (CarMaintenance $maintenance) {
            if ($maintenance->wasChanged('status')) {
                Activity::record('maintenance.updated', $maintenance,
                    'Perawatan '.$maintenance->maintenance_type.' '.$maintenance->car?->name.': '.(CarMaintenance::STATUSES[$maintenance->status] ?? $maintenance->status));
            }
        });

        Event::listen(Login::class, fn (Login $e) => Activity::record('auth.login', $e->user, 'Masuk ke dashboard', $e->user->getAuthIdentifier()));
        Event::listen(Logout::class, fn (Logout $e) => $e->user && Activity::record('auth.logout', $e->user, 'Keluar dari dashboard', $e->user->getAuthIdentifier()));
        Event::listen(PasswordReset::class, fn (PasswordReset $e) => Activity::record('auth.password_reset', $e->user, 'Mengatur ulang password lewat tautan email', $e->user->getAuthIdentifier()));
        Event::listen(Failed::class, fn (Failed $e) => Activity::record('auth.failed', null, 'Gagal masuk dengan email '.($e->credentials['email'] ?? '-'), null));
    }
}
