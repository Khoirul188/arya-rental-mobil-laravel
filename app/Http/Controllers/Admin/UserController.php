<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DriverService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Akun internal (AUTH-03). Akun tidak dihapus, hanya dinonaktifkan. */
class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::with('roles', 'driverProfile')->orderBy('name')->paginate(15)]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new User);

        return redirect()->route('admin.users.index')->with('status', 'Akun dibuat.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->save($request, $user);

        return redirect()->route('admin.users.index')->with('status', 'Akun disimpan.');
    }

    private function save(Request $request, User $user): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['required_if:role,driver', 'nullable', 'string', 'max:20'],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'license_number' => ['exclude_unless:role,driver', 'required', 'string', 'max:30',
                Rule::unique('driver_profiles')->ignore($user->driverProfile?->id)],
            'license_expires_at' => ['exclude_unless:role,driver', 'required', 'date'],
            'driver_status' => ['exclude_unless:role,driver', 'required', 'in:active,inactive'],
            'can_record' => ['nullable', 'boolean'],
            'can_expense' => ['nullable', 'boolean'],
        ], [
            'required' => ':attribute wajib diisi.',
            'required_if' => 'Nomor WhatsApp sopir wajib diisi.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'license_number.unique' => 'Nomor SIM sudah dipakai sopir lain.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $active = (bool) ($data['is_active'] ?? false);

        // Admin tidak bisa mengunci dirinya sendiri.
        if ($user->is($request->user()) && (! $active || $data['role'] !== Role::Admin->value)) {
            $this->refuse('Anda tidak bisa menonaktifkan atau mengganti role akun sendiri.');
        }

        $stopsDriving = ! $active || $data['role'] !== Role::Driver->value || ($data['driver_status'] ?? '') !== 'active';

        DB::transaction(function () use ($data, $user, $active, $stopsDriving) {
            // Kunci baris sopir yang sama dengan saat penugasan, agar tidak dinonaktifkan sambil ditugaskan.
            if ($user->exists && $stopsDriving) {
                User::whereKey($user->id)->lockForUpdate()->first();

                if ($user->driverAssignments()->whereIn('task_status', DriverService::ACTIVE)
                    ->whereHas('booking', fn ($q) => $q->where('booking_status', BookingStatus::Approved))->exists()) {
                    $this->refuse('Sopir ini masih punya tugas aktif. Tugaskan sopir pengganti dulu.');
                }
            }

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => filled($data['phone'] ?? null) ? Phone::normalize($data['phone']) : null,
                'is_active' => $active,
            ]);

            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }

            $user->save();
            $user->syncRoles($data['role']);
            // Izin mencatat pembayaran dan pengeluaran diberikan per orang, hanya untuk Staf.
            $user->syncPermissions($data['role'] === Role::Staff->value ? array_keys(array_filter([
                'payments.record' => ! empty($data['can_record']),
                'expenses.record' => ! empty($data['can_expense']),
            ])) : []);

            if ($data['role'] === Role::Driver->value) {
                $user->driverProfile()->updateOrCreate([], [
                    'license_number' => $data['license_number'],
                    'license_expires_at' => $data['license_expires_at'],
                    'status' => $data['driver_status'],
                ]);
            }
        });
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['user' => $message]);
    }
}
