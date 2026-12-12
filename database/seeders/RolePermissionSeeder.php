<?php

namespace Database\Seeders;

use App\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = [
            'users.manage', 'cars.manage', 'customers.view', 'customers.manage',
            'bookings.view', 'bookings.approve', 'payments.record', 'payments.verify',
            'handovers.manage', 'returns.manage', 'inspections.manage',
            'drivers.manage', 'expenses.record', 'expenses.manage',
            'assignments.view-own', 'assignments.update-own',
            'reports.view', 'settings.manage', 'activity-logs.view',
        ];

        foreach ($all as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // payments.record dan expenses.record untuk Staf diberikan per orang.
        $map = [
            Role::Admin->value => $all,
            Role::Staff->value => [
                'bookings.view', 'customers.view', 'handovers.manage',
                'returns.manage', 'inspections.manage',
            ],
            Role::Driver->value => ['assignments.view-own', 'assignments.update-own'],
            Role::Owner->value => ['bookings.view', 'reports.view'],
        ];

        foreach ($map as $role => $permissions) {
            RoleModel::findOrCreate($role, 'web')->syncPermissions($permissions);
        }
    }
}
