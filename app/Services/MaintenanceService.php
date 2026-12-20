<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ExpenseCategory;
use App\Models\Booking;
use App\Models\Car;
use App\Models\CarMaintenance;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Riwayat perawatan mobil. Perawatan yang masih terbuka (dijadwalkan atau dikerjakan)
 * membuat mobil tidak tersedia pada rentang waktunya (lihat Car::scopeAvailableBetween).
 */
class MaintenanceService
{
    public const TYPES = ['Servis rutin', 'Ganti oli', 'Ban dan rem', 'Perbaikan mesin', 'Perbaikan bodi', 'Pajak dan STNK', 'Lainnya'];

    /** @param  array{maintenance_type:string, description:?string, start_at:string, end_at:?string, status:string}  $data */
    public function schedule(Car $car, User $user, array $data): CarMaintenance
    {
        return DB::transaction(function () use ($car, $user, $data) {
            // Mobil dikunci seperti pada persetujuan pemesanan, agar tidak berbenturan dengan booking baru.
            $car = Car::whereKey($car->id)->lockForUpdate()->firstOrFail();
            $start = Carbon::parse($data['start_at']);
            $end = filled($data['end_at'] ?? null) ? Carbon::parse($data['end_at']) : null;

            if ($end && $end->lte($start)) {
                $this->refuse('Jadwal selesai harus lebih akhir dari jadwal mulai.');
            }

            if ($data['status'] === 'in_progress' && $start->gt(now()->addMinutes(5))) {
                $this->refuse('Perawatan yang sedang dikerjakan tidak boleh dimulai di masa depan. Pilih status "Dijadwalkan".');
            }

            $clash = Booking::where('car_id', $car->id)
                ->where('booking_status', BookingStatus::Approved)
                ->whereDoesntHave('rentalReturn')
                ->where('start_at', '<', $end ?? $start->copy()->addYears(10))
                ->where('end_at', '>', $start)
                ->pluck('booking_code');

            if ($clash->isNotEmpty()) {
                $this->refuse('Bentrok dengan pemesanan yang sudah disetujui: '.$clash->implode(', ').'. Batalkan atau pindahkan pemesanan itu dulu, atau pilih waktu lain.');
            }

            if ($data['status'] === 'in_progress' && Booking::where('car_id', $car->id)->whereHas('handover')->whereDoesntHave('rentalReturn')->exists()) {
                $this->refuse('Mobil sedang dibawa penyewa dan belum dikembalikan.');
            }

            return $car->maintenances()->create([
                'maintenance_type' => $data['maintenance_type'],
                'description' => $data['description'] ?? null,
                'start_at' => $start,
                'end_at' => $end,
                'cost' => 0,
                'status' => $data['status'],
                'created_by' => $user->id,
            ]);
        });
    }

    /** Menyelesaikan perawatan. Biaya (jika ada) otomatis tercatat sebagai pengeluaran, sekali saja. */
    public function finish(CarMaintenance $maintenance, User $user, Carbon $end, int $cost, ExpenseCategory $category): CarMaintenance
    {
        return DB::transaction(function () use ($maintenance, $user, $end, $cost, $category) {
            $locked = CarMaintenance::whereKey($maintenance->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOpen()) {
                $this->refuse('Perawatan ini sudah '.strtolower($locked->statusLabel()).'.');
            }

            if ($end->lt($locked->start_at)) {
                $this->refuse('Waktu selesai tidak boleh sebelum waktu mulai ('.$locked->start_at->format('d/m/Y H:i').').');
            }

            if ($end->gt(now()->addMinutes(5))) {
                $this->refuse('Waktu selesai tidak boleh di masa depan.');
            }

            $locked->update(['end_at' => $end, 'cost' => $cost, 'status' => 'completed']);

            if ($cost > 0) {
                Expense::create([
                    'car_id' => $locked->car_id,
                    'maintenance_id' => $locked->id,
                    'category' => $category,
                    'description' => 'Perawatan: '.$locked->maintenance_type.($locked->description ? ' - '.$locked->description : ''),
                    'amount' => $cost,
                    'expense_date' => $end->toDateString(),
                    'created_by' => $user->id,
                ]);
            }

            return $locked;
        });
    }

    public function cancel(CarMaintenance $maintenance): void
    {
        DB::transaction(function () use ($maintenance) {
            $locked = CarMaintenance::whereKey($maintenance->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isOpen()) {
                $this->refuse('Perawatan ini sudah '.strtolower($locked->statusLabel()).'.');
            }

            $locked->update(['status' => 'cancelled']);
        });
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['maintenance' => $message]);
    }
}
