<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FollowUpVisitTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_follow_up_visit_keeps_the_work_order_open_and_visit_context_separate(): void
    {
        $this->actingAsSuperAdmin();
        $firstEmployee = $this->employee('Ada', 'Jansen');
        $secondEmployee = $this->employee('Bram', 'Vos');
        $thirdEmployee = $this->employee('Cees', 'Smit');
        $inactive = $this->employee('Daan', 'Kuiper', false);
        $customer = $this->customer('Vervolg');
        $site = $this->site($customer['id'], 'Utrecht');

        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Defecte circulatiepomp',
            'type' => 'repair',
        ]))->assertSuccessful()->json('data');
        $this->assertSame([], $order['visits']);

        $visitOne = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-21 08:00:00',
            'planned_end' => '2026-12-21 12:00:00',
            'notes' => 'Diagnose op locatie',
        ])->assertSuccessful()->json('data.visits.0.id');

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitOne.'/assignments', [
            'employee_id' => $firstEmployee->id,
            'role' => 'lead',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitOne.'/status', [
            'status' => 'in_progress',
        ])->assertSuccessful();

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/tasks', [
            'title' => 'Pomp inspecteren',
            'service_visit_id' => $visitOne,
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Afdichting is defect',
            'description' => 'De pomp kan niet worden hersteld zonder vervangende afdichting.',
            'service_visit_id' => $visitOne,
        ])->assertSuccessful();

        $afterFirst = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitOne.'/status', [
            'status' => 'completed',
            'completion_notes' => 'Diagnose afgerond, vervolgbezoek nodig.',
        ])->assertSuccessful()->json('data');
        $this->assertSame('in_progress', $afterFirst['status']);
        $this->assertSame('completed', $afterFirst['visits'][0]['status']);
        $this->assertSame('Diagnose afgerond, vervolgbezoek nodig.', $afterFirst['visits'][0]['completion_notes']);
        $this->assertSame($visitOne, $afterFirst['findings'][0]['service_visit_id']);
        $this->assertSame($visitOne, $afterFirst['tasks'][0]['service_visit_id']);

        $visitTwo = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-22 09:00:00',
            'planned_end' => '2026-12-22 13:00:00',
            'notes' => 'Afdichting vervangen',
        ])->assertSuccessful()->json('data.visits.1.id');

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitTwo.'/assignments', [
            'employee_id' => $secondEmployee->id,
            'role' => 'technician',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitTwo.'/assignments', [
            'employee_id' => $thirdEmployee->id,
            'role' => 'assistant',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitTwo.'/assignments', [
            'employee_id' => $inactive->id,
            'role' => 'technician',
        ])->assertUnprocessable()->assertJsonValidationErrors(['employee_id']);
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitTwo.'/assignments', [
            'employee_id' => $secondEmployee->id,
            'role' => 'lead',
        ])->assertUnprocessable()->assertJsonValidationErrors(['employee_id']);

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/materials', [
            'name' => 'Pompafdichting',
            'unit' => 'stuks',
            'planned_quantity' => 1,
            'used_quantity' => 1,
            'service_visit_id' => $visitTwo,
        ])->assertSuccessful();

        $withSecond = $this->getJson('/api/v1/work-orders/'.$order['id'])->assertSuccessful()->json('data');
        $this->assertCount(2, $withSecond['visits']);
        $this->assertSame('completed', $withSecond['visits'][0]['status']);
        $this->assertSame('scheduled', $withSecond['visits'][1]['status']);
        $this->assertSame($firstEmployee->id, $withSecond['visits'][0]['assignments'][0]['employee']['id']);
        $this->assertCount(2, collect($withSecond['visits'][1]['assignments'])->whereNull('removed_at'));
        $this->assertSame($visitOne, $withSecond['findings'][0]['service_visit_id']);
        $this->assertSame($visitOne, $withSecond['visits'][0]['findings'][0]['service_visit_id']);
        $this->assertSame([], $withSecond['visits'][1]['findings']);
        $this->assertSame($visitTwo, $withSecond['materials'][0]['service_visit_id']);
        $this->assertSame($visitOne, $withSecond['tasks'][0]['service_visit_id']);
        $this->assertSame('in_progress', $withSecond['status']);

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitTwo.'/status', [
            'status' => 'in_progress',
        ])->assertSuccessful();
        $afterSecond = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitTwo.'/status', [
            'status' => 'completed',
            'completion_notes' => 'Afdichting geplaatst.',
        ])->assertSuccessful()->json('data');
        $this->assertSame('in_progress', $afterSecond['status']);
        $this->assertSame('completed', $afterSecond['visits'][0]['status']);
        $this->assertSame('completed', $afterSecond['visits'][1]['status']);
        $this->assertSame('Diagnose afgerond, vervolgbezoek nodig.', $afterSecond['visits'][0]['completion_notes']);

        $assignmentId = collect($afterSecond['visits'][0]['assignments'])->firstWhere('removed_at', null)['id'];
        $this->deleteJson('/api/v1/work-orders/'.$order['id'].'/assignments/'.$assignmentId)->assertSuccessful();

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/status', [
            'status' => 'completed',
            'resolution' => 'Pomp hersteld na vervolgbezoek.',
        ])->assertSuccessful()->assertJsonPath('data.status', 'completed');

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-23 08:00:00',
            'planned_end' => '2026-12-23 10:00:00',
        ])->assertUnprocessable()->assertJsonValidationErrors(['work_order']);

        $events = collect($this->getJson('/api/v1/work-orders/'.$order['id'].'/activity')->assertSuccessful()->json('data'))
            ->pluck('event');
        foreach (['created', 'visit_scheduled', 'employee_assigned', 'visit_started', 'finding_added', 'visit_completed', 'material_added', 'employee_removed', 'completed'] as $event) {
            $this->assertTrue($events->contains($event), $event);
        }
        $this->assertSame(2, $events->filter(fn (string $event): bool => $event === 'visit_scheduled')->count());
        $this->assertSame(2, $events->filter(fn (string $event): bool => $event === 'visit_completed')->count());
    }

    public function test_a_work_order_can_still_close_while_a_follow_up_visit_is_scheduled(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Openbesluit');
        $site = $this->site($customer['id'], 'Zwolle');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Herstel met later bezoek',
        ]))->assertSuccessful()->json('data.id');

        $first = $this->postJson('/api/v1/work-orders/'.$orderId.'/visits', [
            'planned_start' => '2026-12-21 08:00:00',
            'planned_end' => '2026-12-21 10:00:00',
        ])->assertSuccessful()->json('data.visits.0.id');
        $this->postJson('/api/v1/work-orders/'.$orderId.'/visits/'.$first.'/status', ['status' => 'in_progress'])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$orderId.'/visits/'.$first.'/status', [
            'status' => 'completed',
            'completion_notes' => 'Eerste bezoek afgerond.',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$orderId.'/visits', [
            'planned_start' => '2026-12-24 09:00:00',
            'planned_end' => '2026-12-24 11:00:00',
        ])->assertSuccessful();

        $this->postJson('/api/v1/work-orders/'.$orderId.'/status', [
            'status' => 'completed',
            'resolution' => 'Werkopdracht afgerond terwijl het vervolgbezoek gepland blijft.',
        ])->assertSuccessful()->assertJsonPath('data.status', 'completed');
        $closed = $this->getJson('/api/v1/work-orders/'.$orderId)->assertSuccessful()->json('data');
        $this->assertSame('scheduled', $closed['visits'][1]['status']);
        $this->assertSame('completed', $closed['visits'][0]['status']);
        $this->assertSame(1, WorkOrder::query()->count());
    }

    public function test_follow_up_visits_respect_visit_and_assignment_permissions(): void
    {
        $this->actingAsSuperAdmin();
        $employee = $this->employee('Eva', 'Mulder');
        $customer = $this->customer('Rechten');
        $site = $this->site($customer['id'], 'Leiden');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data.id');
        $visitId = $this->postJson('/api/v1/work-orders/'.$orderId.'/visits', [
            'planned_start' => '2026-12-21 08:00:00',
            'planned_end' => '2026-12-21 12:00:00',
        ])->assertSuccessful()->json('data.visits.0.id');
        $this->postJson('/api/v1/work-orders/'.$orderId.'/visits/'.$visitId.'/status', ['status' => 'in_progress'])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$orderId.'/visits/'.$visitId.'/status', [
            'status' => 'completed',
            'completion_notes' => 'Eerste bezoek klaar.',
        ])->assertSuccessful();

        $this->actingAsWith(['view work_orders']);
        $this->postJson('/api/v1/work-orders/'.$orderId.'/visits', [
            'planned_start' => '2026-12-22 09:00:00',
            'planned_end' => '2026-12-22 11:00:00',
        ])->assertForbidden();

        $this->actingAsWith(['manage work order visits']);
        $followUp = $this->postJson('/api/v1/work-orders/'.$orderId.'/visits', [
            'planned_start' => '2026-12-22 09:00:00',
            'planned_end' => '2026-12-22 11:00:00',
        ])->assertSuccessful()->json('data.visits.1.id');
        $this->postJson('/api/v1/work-orders/'.$orderId.'/visits/'.$followUp.'/assignments', [
            'employee_id' => $employee->id,
            'role' => 'technician',
        ])->assertForbidden();

        $this->actingAsWith(['assign work order employees']);
        $this->postJson('/api/v1/work-orders/'.$orderId.'/visits/'.$followUp.'/assignments', [
            'employee_id' => $employee->id,
            'role' => 'technician',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$orderId.'/visits', [
            'planned_start' => '2026-12-23 09:00:00',
            'planned_end' => '2026-12-23 11:00:00',
        ])->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function customer(string $name): array
    {
        return $this->postJson('/api/v1/customers', [
            'name' => $name,
            'reference' => 'WF05-'.$name,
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
            'source' => 'internal',
        ], $overrides);
    }

    private function employee(string $first, string $last, bool $active = true): Employee
    {
        $location = EmployeeLocation::factory()->create(['is_active' => true]);
        $role = EmployeeRole::factory()->create(['is_active' => true]);

        return Employee::factory()->create([
            'employee_role_id' => $role->id,
            'employee_location_id' => $location->id,
            'first_name' => $first,
            'last_name' => $last,
            'is_active' => $active,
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
