<?php

namespace Tests\Feature\Employees;

use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\Employees\Models\OrganizationLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationLevelUsageTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_counts_linked_roles_and_unique_active_colleagues(): void
    {
        $location = EmployeeLocation::factory()->create(['is_active' => true]);
        $level = OrganizationLevel::factory()->create(['name' => 'Usage level '.uniqid(), 'is_active' => true, 'color' => '#254F80']);
        $role = EmployeeRole::factory()->create(['organization_level_id' => $level->id, 'is_active' => true]);
        EmployeeRole::factory()->create(['organization_level_id' => $level->id, 'is_active' => false]);
        Employee::factory()->create(['employee_role_id' => $role->id, 'employee_location_id' => $location->id, 'is_active' => true]);
        Employee::factory()->create(['employee_role_id' => $role->id, 'employee_location_id' => $location->id, 'is_active' => true]);
        Employee::factory()->create(['employee_role_id' => $role->id, 'employee_location_id' => $location->id, 'is_active' => false]);

        $this->actingAsSuperAdmin();
        $this->getJson('/api/v1/organization-levels/'.$level->id)
            ->assertOk()
            ->assertJsonPath('data.usage.roles_count', 2)
            ->assertJsonPath('data.usage.employees_count', 2)
            ->assertJsonPath('data.usage.saved_active', true);
    }
}
