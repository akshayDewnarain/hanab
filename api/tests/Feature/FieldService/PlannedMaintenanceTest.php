<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PlannedMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_colleagues_cannot_manage_planned_maintenance(): void
    {
        $this->getJson('/api/v1/planned-maintenances')->assertUnauthorized();

        $this->actingAsSuperAdmin();
        $customer = $this->customer('Poort');
        $site = $this->site($customer['id'], 'Utrecht');
        $created = $this->postJson('/api/v1/planned-maintenances', $this->payload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data');

        $this->actingAsColleague();
        $this->getJson('/api/v1/planned-maintenances')->assertForbidden();
        $this->postJson('/api/v1/planned-maintenances', [])->assertForbidden();
        $this->getJson('/api/v1/planned-maintenances/'.$created['id'])->assertForbidden();
        $this->putJson('/api/v1/planned-maintenances/'.$created['id'], [])->assertForbidden();
        $this->deleteJson('/api/v1/planned-maintenances/'.$created['id'])->assertForbidden();
        $this->postJson('/api/v1/planned-maintenances/'.$created['id'].'/work-orders', ['work_order_id' => 1])->assertForbidden();
    }

    public function test_planned_maintenance_can_be_created_edited_listed_and_kept_on_its_site(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Rivier');
        $other = $this->customer('Polder');
        $site = $this->site($customer['id'], 'Westpoort');
        $laterSite = $this->site($customer['id'], 'Oostpoort');
        $foreign = $this->site($other['id'], 'Rotterdam');

        $this->postJson('/api/v1/planned-maintenances', $this->payload($customer['id'], $foreign['id']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_site_id']);

        $created = $this->postJson('/api/v1/planned-maintenances', $this->payload($customer['id'], $site['id'], [
            'title' => 'Periodieke inspectie luchtbehandelingsinstallatie',
            'description' => 'Filters en riemen controleren.',
            'planned_date' => '2027-03-12',
            'notes' => 'Melden bij de receptie.',
        ]))->assertSuccessful()->json('data');

        $this->assertSame('2027-03-12', $created['planned_date']);
        $this->assertSame($site['id'], $created['service_site_id']);
        $this->assertFalse($created['has_work_order']);
        $this->assertSame([], $created['work_orders']);
        $this->assertSame(0, WorkOrder::query()->count());

        $this->getJson('/api/v1/planned-maintenances?filter[customer_id]='.$customer['id'].'&filter[service_site_id]='.$site['id'].'&filter[planned_date_between][]=2027-03-01&filter[planned_date_between][]=2027-03-31&search=luchtbehandeling&sort=planned_date')
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', $created['id']);

        $updated = $this->putJson('/api/v1/planned-maintenances/'.$created['id'], $this->payload($customer['id'], $laterSite['id'], [
            'title' => 'Periodieke inspectie luchtbehandelingsinstallatie',
            'planned_date' => '2027-03-19',
            'notes' => 'Nieuwe datum afgestemd.',
        ]))->assertSuccessful()->json('data');

        $this->assertSame('2027-03-19', $updated['planned_date']);
        $this->assertSame($laterSite['id'], $updated['service_site_id']);
        $this->assertSame('Nieuwe datum afgestemd.', $updated['notes']);
    }

    public function test_a_work_order_can_be_created_from_planned_maintenance_without_changing_execution(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Haven');
        $other = $this->customer('Kade');
        $site = $this->site($customer['id'], 'Amsterdam');
        $foreign = $this->site($other['id'], 'Leiden');

        $maintenance = $this->postJson('/api/v1/planned-maintenances', $this->payload($customer['id'], $site['id'], [
            'title' => 'Periodieke inspectie',
            'planned_date' => '2027-04-02',
        ]))->assertSuccessful()->json('data');

        $direct = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Directe werkopdracht',
        ]))->assertSuccessful()->json('data');
        $this->assertMatchesRegularExpression('/^WO-\d{4}-\d{6}$/', $direct['number']);
        $this->assertSame('draft', $direct['status']);
        $this->assertSame([], $direct['planned_maintenances'] ?? []);

        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Periodieke inspectie',
            'type' => 'maintenance',
            'source' => 'internal',
            'due_date' => '2027-04-02',
        ]))->assertSuccessful()->json('data');

        $linked = $this->postJson('/api/v1/planned-maintenances/'.$maintenance['id'].'/work-orders', [
            'work_order_id' => $order['id'],
        ])->assertSuccessful()->json('data');

        $this->assertTrue($linked['has_work_order']);
        $this->assertSame($order['number'], $linked['work_orders'][0]['number']);
        $this->assertSame('2027-04-02', $linked['planned_date']);
        $this->assertSame('draft', $this->getJson('/api/v1/work-orders/'.$order['id'])->json('data.status'));
        $this->assertSame($maintenance['id'], $this->getJson('/api/v1/work-orders/'.$order['id'])->json('data.planned_maintenances.0.id'));
        $this->assertSame([], $this->getJson('/api/v1/work-orders/'.$order['id'])->json('data.visits'));

        $this->postJson('/api/v1/planned-maintenances/'.$maintenance['id'].'/work-orders', [
            'work_order_id' => $order['id'],
        ])->assertSuccessful();
        $this->assertSame(1, PlannedMaintenance::query()->findOrFail($maintenance['id'])->workOrders()->count());

        $this->putJson('/api/v1/work-orders/'.$order['id'], $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Inspectie bijgewerkt',
            'type' => 'maintenance',
            'source' => 'internal',
        ]))->assertSuccessful();
        $this->assertSame('Periodieke inspectie', $this->getJson('/api/v1/planned-maintenances/'.$maintenance['id'])->json('data.title'));

        $foreignOrder = $this->postJson('/api/v1/work-orders', $this->orderPayload($other['id'], $foreign['id']))
            ->assertSuccessful()
            ->json('data');
        $this->postJson('/api/v1/planned-maintenances/'.$maintenance['id'].'/work-orders', [
            'work_order_id' => $foreignOrder['id'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['work_order_id']);
        $this->assertSame(1, PlannedMaintenance::query()->findOrFail($maintenance['id'])->workOrders()->count());
        $this->assertNotNull(WorkOrder::query()->find($foreignOrder['id']));

        $this->putJson('/api/v1/planned-maintenances/'.$maintenance['id'], $this->payload($other['id'], $foreign['id'], [
            'title' => 'Periodieke inspectie',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['customer_id']);

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/status', ['status' => 'planned'])->assertSuccessful();
        $this->assertSame('2027-04-02', PlannedMaintenance::query()->findOrFail($maintenance['id'])->planned_date?->toDateString());

        $employee = $this->employee('Ada', 'Jansen');
        $second = $this->employee('Bram', 'Vos');
        $withVisit = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2027-04-02 08:00:00',
            'planned_end' => '2027-04-02 12:00:00',
        ])->assertSuccessful()->json('data');
        $visitId = $withVisit['visits'][0]['id'];
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2027-04-09 08:00:00',
            'planned_end' => '2027-04-09 10:00:00',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitId.'/assignments', [
            'employee_id' => $employee->id,
            'role' => 'lead',
        ])->assertSuccessful();
        $assigned = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitId.'/assignments', [
            'employee_id' => $second->id,
            'role' => 'technician',
        ])->assertSuccessful()->json('data');
        $this->assertCount(2, $assigned['visits']);
        $this->assertCount(2, $assigned['visits'][0]['assignments']);

        $request = $this->postJson('/api/v1/service-requests', [
            'title' => 'Losse melding',
            'description' => 'Blijft apart van het onderhoud.',
            'customer_id' => $customer['id'],
            'service_site_id' => $site['id'],
            'reporter_name' => 'Noor',
            'channel' => 'phone',
        ])->assertSuccessful()->json('data');
        $this->postJson('/api/v1/service-requests/'.$request['id'].'/work-orders', [
            'work_order_id' => $direct['id'],
        ])->assertSuccessful();
        $this->assertSame(1, ServiceRequest::query()->findOrFail($request['id'])->workOrders()->count());
        $this->assertSame(0, PlannedMaintenance::query()->findOrFail($maintenance['id'])->workOrders()->whereKey($direct['id'])->count());
    }

    public function test_creating_a_work_order_from_planned_maintenance_is_atomic(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Delta');
        $other = $this->customer('Eems');
        $site = $this->site($customer['id'], 'Rotterdam');
        $foreign = $this->site($other['id'], 'Delfzijl');
        $maintenance = $this->postJson('/api/v1/planned-maintenances', $this->payload($customer['id'], $site['id'], [
            'title' => 'Periodieke inspectie',
            'planned_date' => '2027-06-04',
        ]))->assertSuccessful()->json('data');

        $before = WorkOrder::query()->count();
        $this->postJson('/api/v1/planned-maintenances/'.$maintenance['id'].'/work-orders', $this->orderPayload($other['id'], $foreign['id'], [
            'title' => 'Verkeerde klant',
            'type' => 'maintenance',
            'source' => 'internal',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['work_order_id']);
        $this->assertSame($before, WorkOrder::query()->count());
        $this->assertSame(0, PlannedMaintenance::query()->findOrFail($maintenance['id'])->workOrders()->count());
        $this->assertSame('2027-06-04', PlannedMaintenance::query()->findOrFail($maintenance['id'])->planned_date?->toDateString());

        $created = $this->postJson('/api/v1/planned-maintenances/'.$maintenance['id'].'/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Periodieke inspectie',
            'type' => 'maintenance',
            'source' => 'internal',
            'due_date' => '2027-06-04',
        ]))->assertSuccessful()->json('data');

        $this->assertTrue($created['has_work_order']);
        $this->assertMatchesRegularExpression('/^WO-\d{4}-\d{6}$/', $created['work_orders'][0]['number']);
        $this->assertSame('2027-06-04', $created['planned_date']);
        $orderId = $created['work_orders'][0]['id'];
        $order = $this->getJson('/api/v1/work-orders/'.$orderId)->assertSuccessful()->json('data');
        $this->assertSame('draft', $order['status']);
        $this->assertSame($maintenance['id'], $order['planned_maintenances'][0]['id']);
        $this->assertSame([], $order['visits']);
        $this->assertSame('2027-06-04', $order['due_date']);

        $second = $this->postJson('/api/v1/planned-maintenances/'.$maintenance['id'].'/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Tweede opdracht',
            'type' => 'maintenance',
            'source' => 'internal',
        ]))->assertSuccessful()->json('data');
        $this->assertCount(2, $second['work_orders']);
        $this->assertNotSame($created['work_orders'][0]['number'], $second['work_orders'][1]['number']);

        $direct = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Losse werkopdracht',
        ]))->assertSuccessful()->json('data');
        $this->assertSame([], $direct['planned_maintenances'] ?? []);

        $this->actingAsWith(['link planned maintenance work orders', 'view planned_maintenances']);
        $this->postJson('/api/v1/planned-maintenances/'.$maintenance['id'].'/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertForbidden();
        $this->actingAsWith(['create work_orders', 'view planned_maintenances']);
        $this->postJson('/api/v1/planned-maintenances/'.$maintenance['id'].'/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertForbidden();
    }

    public function test_permissions_and_linked_deletions_stay_safe(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Beheer');
        $site = $this->site($customer['id'], 'Delft');
        $maintenance = $this->postJson('/api/v1/planned-maintenances', $this->payload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data');

        $this->actingAsWith(['view planned_maintenances']);
        $this->getJson('/api/v1/planned-maintenances')->assertSuccessful();
        $this->postJson('/api/v1/planned-maintenances', $this->payload($customer['id'], $site['id']))->assertForbidden();
        $this->putJson('/api/v1/planned-maintenances/'.$maintenance['id'], $this->payload($customer['id'], $site['id'], [
            'title' => 'Mag niet',
        ]))->assertForbidden();

        $this->actingAsWith(['view planned_maintenances', 'create planned_maintenances', 'update planned_maintenances']);
        $this->putJson('/api/v1/planned-maintenances/'.$maintenance['id'], $this->payload($customer['id'], $site['id'], [
            'title' => 'Bijgewerkt door planner',
            'planned_date' => '2027-05-01',
        ]))->assertSuccessful()->assertJsonPath('data.title', 'Bijgewerkt door planner');
        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))->assertForbidden();
        $this->assertSame(403, $order->status());

        $this->actingAsSuperAdmin();
        $createdOrder = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data');
        $this->actingAsWith(['link planned maintenance work orders', 'create work_orders', 'view work_orders', 'view planned_maintenances']);
        $this->postJson('/api/v1/planned-maintenances/'.$maintenance['id'].'/work-orders', [
            'work_order_id' => $createdOrder['id'],
        ])->assertSuccessful();

        $this->actingAsSuperAdmin();
        $this->deleteJson('/api/v1/planned-maintenances/'.$maintenance['id'])->assertUnprocessable();
        $this->assertNotNull(PlannedMaintenance::query()->find($maintenance['id']));
        $this->deleteJson('/api/v1/customers/'.$customer['id'])->assertStatus(409);
        $this->deleteJson('/api/v1/service-sites/'.$site['id'])->assertStatus(409);

        $this->deleteJson('/api/v1/work-orders/'.$createdOrder['id'])->assertSuccessful();
        $this->assertNull(WorkOrder::query()->find($createdOrder['id']));
        $this->assertSame(0, PlannedMaintenance::query()->findOrFail($maintenance['id'])->workOrders()->count());
        $this->deleteJson('/api/v1/planned-maintenances/'.$maintenance['id'])->assertSuccessful();
        $this->assertNull(PlannedMaintenance::query()->find($maintenance['id']));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(int $customerId, int $siteId, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Gepland onderhoud',
            'description' => 'Periodieke controle.',
            'customer_id' => $customerId,
            'service_site_id' => $siteId,
            'planned_date' => '2027-02-01',
            'notes' => null,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function orderPayload(int $customerId, int $siteId, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Servicebezoek',
            'description' => 'Controle van de installatie.',
            'customer_id' => $customerId,
            'service_site_id' => $siteId,
            'type' => 'repair',
            'priority' => 'normal',
            'source' => 'phone',
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function customer(string $name): array
    {
        return $this->postJson('/api/v1/customers', [
            'name' => $name,
            'reference' => 'PM-'.$name,
            'email' => strtolower($name).'@example.test',
            'phone' => '0101234567',
            'is_active' => true,
        ])->assertSuccessful()->json('data');
    }

    /**
     * @return array<string, mixed>
     */
    private function site(int $customerId, string $city): array
    {
        return $this->postJson('/api/v1/service-sites', [
            'customer_id' => $customerId,
            'name' => $city,
            'street' => 'Havenweg 1',
            'postal_code' => '1234AB',
            'city' => $city,
            'country' => 'NL',
            'instructions' => 'Meld je bij de receptie.',
            'is_active' => true,
        ])->assertSuccessful()->json('data');
    }

    private function employee(string $first, string $last): Employee
    {
        $location = EmployeeLocation::factory()->create(['is_active' => true]);
        $role = EmployeeRole::factory()->create(['is_active' => true]);

        return Employee::factory()->create([
            'employee_role_id' => $role->id,
            'employee_location_id' => $location->id,
            'first_name' => $first,
            'last_name' => $last,
            'is_active' => true,
        ]);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function actingAsWith(array $permissions): User
    {
        $user = User::factory()->create();
        $permissions[] = 'access field service';
        foreach (array_unique($permissions) as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($user);

        return $user;
    }
}
