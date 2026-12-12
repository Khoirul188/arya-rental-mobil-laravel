<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun contoh dengan password lemah: jangan dibuat di server produksi.
        if (! app()->environment('local', 'testing')) {
            return;
        }

        foreach (Role::cases() as $role) {
            $user = User::firstOrCreate(
                ['email' => $role->value.'@aryarental.test'],
                ['name' => $role->label(), 'password' => 'password'],
            );

            $user->syncRoles($role->value);

            if ($role === Role::Driver) {
                $user->driverProfile()->firstOrCreate([], [
                    'license_number' => 'SIM-CONTOH-001',
                    'license_expires_at' => now()->addYears(3),
                    'daily_fee' => 150000,
                ]);
            }
        }
    }
}
