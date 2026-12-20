<?php

use Domain\Auth\Models\Role;
use Domain\Auth\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $guard = config('auth.defaults.guard', 'web');
        $smoelenboek = Permission::findOrCreate('access smoelenboek', $guard);
        $fieldService = Permission::findOrCreate('access field service', $guard);

        $smoelenboekSignals = [
            'view employees',
            'view employee_roles',
            'view employee_skills',
            'view employee_certificates',
            'view skills',
            'view certificates',
            'view organization_levels',
            'view employee_locations',
            'import employees',
        ];
        $fieldServiceSignals = [
            'view work_orders',
            'view customers',
            'view service_sites',
            'view service_requests',
            'view planned_maintenances',
            'manage work order visits',
            'assign work order employees',
            'manage work order tasks',
            'manage work order materials',
            'manage work order findings',
            'complete work orders',
            'cancel work orders',
            'resolve service requests',
            'link service request work orders',
            'link planned maintenance work orders',
            'publish service request updates',
        ];

        Role::query()->where('guard_name', $guard)->each(function (Role $role) use ($smoelenboek, $fieldService, $smoelenboekSignals, $fieldServiceSignals): void {
            $names = $role->permissions()->pluck('name')->all();
            if ($names === ['access customer portal']) {
                return;
            }
            if (array_intersect($names, $smoelenboekSignals) !== []) {
                $role->givePermissionTo($smoelenboek);
            }
            if (array_intersect($names, $fieldServiceSignals) !== []) {
                $role->givePermissionTo($fieldService);
            }
        });

        User::query()->each(function (User $user) use ($smoelenboek, $fieldService, $smoelenboekSignals, $fieldServiceSignals): void {
            $names = $user->permissions()->pluck('name')->all();
            if (array_intersect($names, $smoelenboekSignals) !== []) {
                $user->givePermissionTo($smoelenboek);
            }
            if (array_intersect($names, $fieldServiceSignals) !== []) {
                $user->givePermissionTo($fieldService);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $guard = config('auth.defaults.guard', 'web');
        Permission::query()->where('guard_name', $guard)->whereIn('name', [
            'access smoelenboek',
            'access field service',
        ])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
