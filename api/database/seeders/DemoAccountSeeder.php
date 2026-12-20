<?php

namespace Database\Seeders;

use Domain\Auth\Enums\UserStatus;
use Domain\Auth\Models\Role;
use Domain\Auth\Models\User;
use Domain\Auth\Support\BootstrapRoleNames;
use Domain\Employees\Models\Employee;
use Illuminate\Database\Seeder;

class DemoAccountSeeder extends Seeder
{
    public const PASSWORD = 'HanabDemo2026';

    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $director = Employee::query()->where('employee_number', 'ORG-1001')->first()
            ?? Employee::query()
                ->where('is_active', true)
                ->whereHas('employeeRole', fn ($query) => $query->where('name', 'Directeur'))
                ->orderBy('id')
                ->first();
        $technician = Employee::query()->where('employee_number', 'ORG-1401')->first()
            ?? Employee::query()
                ->where('is_active', true)
                ->whereHas('employeeRole', fn ($query) => $query->where('name', 'Monteur'))
                ->orderBy('id')
                ->first();
        $planner = Employee::query()->where('employee_number', 'ORG-1403')->first();

        $this->account('admin@hanab.test', 'admin', $director);
        $this->account('medewerker@hanab.test', 'technician', $technician);
        $this->account('planner@hanab.test', 'admin', $planner);
        $this->account('agent@hanab.test', BootstrapRoleNames::SUPER_ADMIN, null, 'Cursor Agent');

        foreach ([
            'admin@hanab.test',
            'medewerker@hanab.test',
            'planner@hanab.test',
            'agent@hanab.test',
            'klantbeheerder@rivierenstad.example.test',
            'melder.westpoort@rivierenstad.example.test',
            'melder.rijnpark@rivierenstad.example.test',
            'klantbeheerder@havenstad.example.test',
            'melder.maasvlakte@havenstad.example.test',
        ] as $email) {
            $this->completeSecurity($email);
        }

        foreach ([
            'klantbeheerder@rivierenstad.example.test',
            'melder.westpoort@rivierenstad.example.test',
            'melder.rijnpark@rivierenstad.example.test',
            'klantbeheerder@havenstad.example.test',
            'melder.maasvlakte@havenstad.example.test',
        ] as $email) {
            $this->restorePortalPassword($email);
        }
    }

    private function account(string $email, string $role, ?Employee $employee, ?string $fallbackName = null): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $employee === null ? ($fallbackName ?? $email) : trim($employee->first_name.' '.$employee->last_name),
                'password' => self::PASSWORD,
                'email_verified_at' => now(),
                'status' => UserStatus::Active,
                'password_set_at' => now(),
                'employee_id' => $this->availableEmployeeId($employee),
                'is_internal_account' => false,
            ],
        );

        $user->password = self::PASSWORD;
        $user->status = UserStatus::Active;
        $user->email_verified_at = $user->email_verified_at ?? now();
        $user->password_set_at = $user->password_set_at ?? now();
        if ($employee !== null && $user->employee_id === null && $this->availableEmployeeId($employee) !== null) {
            $user->employee_id = $employee->id;
            $user->name = trim($employee->first_name.' '.$employee->last_name);
        }
        $user->save();

        $roleModel = Role::query()->where('name', $role)->where('guard_name', config('auth.defaults.guard'))->first();
        if ($roleModel instanceof Role) {
            $user->syncRoles([$roleModel]);
        }

        return $user;
    }

    private function availableEmployeeId(?Employee $employee): ?int
    {
        if ($employee === null) {
            return null;
        }

        $taken = User::query()->where('employee_id', $employee->id)->exists();

        return $taken ? null : $employee->id;
    }

    private function completeSecurity(string $email): void
    {
        $user = User::query()->where('email', $email)->first();
        if (! $user instanceof User) {
            return;
        }

        $user->forceFill([
            'two_factor_confirmed_at' => $user->two_factor_confirmed_at ?? now(),
            'onboarding_completed_at' => $user->onboarding_completed_at ?? now(),
            'password_set_at' => $user->password_set_at ?? now(),
            'status' => UserStatus::Active,
        ])->save();
    }

    private function restorePortalPassword(string $email): void
    {
        $user = User::query()->where('email', $email)->first();
        if (! $user instanceof User) {
            return;
        }

        $user->password = self::PASSWORD;
        $user->status = UserStatus::Active;
        $user->password_set_at = now();
        $user->employee_id = null;
        $user->is_internal_account = false;
        $user->save();
    }
}
