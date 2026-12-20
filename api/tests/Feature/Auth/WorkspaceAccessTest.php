<?php

namespace Tests\Feature\Auth;

use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkspaceAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_access_is_separate_from_resource_permissions(): void
    {
        $directory = $this->userWith(['access smoelenboek', 'view employees']);
        $field = $this->userWith(['access field service', 'view work_orders', 'view employees']);
        $fieldWithoutLookup = $this->userWith(['access field service', 'view work_orders']);
        $both = $this->userWith(['access smoelenboek', 'access field service', 'view work_orders']);
        $neither = User::factory()->create();
        $order = WorkOrder::factory()->create();
        $role = EmployeeRole::factory()->create();
        $location = EmployeeLocation::factory()->create();
        $employee = Employee::factory()->create([
            'employee_role_id' => $role->id,
            'employee_location_id' => $location->id,
            'is_active' => true,
        ]);

        $this->actingAs($directory);
        $this->getJson('/api/user')->assertOk()
            ->assertJsonPath('data.modules', ['smoelenboek'])
            ->assertJsonPath('data.insights_access', false);
        $this->getJson('/api/v1/employees')->assertOk();
        $this->getJson('/api/v1/work-orders')->assertForbidden();
        $this->getJson('/api/v1/organogram')->assertOk();
        $this->getJson('/api/v1/dashboard/actions')->assertOk();

        $this->actingAs($field);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.modules', ['field-service']);
        $this->getJson('/api/v1/work-orders/'.$order->id)->assertOk();
        $this->getJson('/api/v1/employees')->assertOk();
        $this->getJson('/api/v1/employees/'.$employee->id)->assertForbidden();
        $this->getJson('/api/v1/organogram')->assertForbidden();
        $this->getJson('/api/v1/employee-roles')->assertForbidden();
        $this->getJson('/api/v1/expertise-search?search=ketel')->assertForbidden();
        $this->getJson('/api/v1/dashboard/actions')->assertForbidden();

        $this->actingAs($fieldWithoutLookup);
        $this->getJson('/api/v1/employees')->assertForbidden();
        $this->getJson('/api/v1/work-orders')->assertOk();

        $this->actingAs($both);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.modules', ['smoelenboek', 'field-service']);

        $this->actingAs($neither);
        $this->getJson('/api/user')->assertOk()->assertJsonPath('data.modules', []);
        $this->getJson('/api/v1/work-orders')->assertForbidden();
        $this->getJson('/api/v1/employees')->assertForbidden();

        $this->actingAsSuperAdmin();
        $modules = $this->getJson('/api/user')->assertOk()->json('data.modules');
        $this->assertEqualsCanonicalizing(['smoelenboek', 'field-service'], $modules);
        $this->getJson('/api/user')->assertJsonPath('data.insights_access', true);
    }

    public function test_portal_users_do_not_receive_internal_workspaces(): void
    {
        $customer = Customer::factory()->create(['is_active' => true]);
        $site = ServiceSite::factory()->create(['customer_id' => $customer->id, 'is_active' => true]);
        $user = User::factory()->create(['employee_id' => null]);
        $user->givePermissionTo(Permission::findOrCreate('access customer portal', 'web'));
        $user->customerMembership()->create([
            'customer_id' => $customer->id,
            'access_level' => 'customer_manager',
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($user);
        $this->getJson('/api/user')->assertOk()
            ->assertJsonPath('data.modules', [])
            ->assertJsonPath('data.portal_access', true)
            ->assertJsonPath('data.internal_access', false);
        $this->getJson('/api/v1/work-orders')->assertForbidden();
        $this->getJson('/api/v1/customers')->assertForbidden();
        $this->assertNotNull($site->id);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWith(array $permissions): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }
}
