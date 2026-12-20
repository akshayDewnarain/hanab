<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\FieldService\Models\ServiceVisit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PlannedMaintenanceCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_colleagues_cannot_read_the_calendar(): void
    {
        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27')
            ->assertUnauthorized();

        $this->actingAsColleague();
        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27')
            ->assertForbidden();
    }

    public function test_calendar_requires_both_planned_maintenance_and_work_order_view_permissions(): void
    {
        $this->actingAsWith(['view planned_maintenances']);
        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27')
            ->assertForbidden();

        $this->actingAsWith(['view work_orders']);
        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27')
            ->assertForbidden();

        $this->actingAsWith(['view planned_maintenances', 'view work_orders']);
        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27')
            ->assertSuccessful()
            ->assertJsonPath('data.timezone', 'Europe/Amsterdam')
            ->assertJsonPath('data.visits', [])
            ->assertJsonPath('data.summary.total', 0);
    }

    public function test_scheduled_maintenance_visit_appears_with_planned_times_and_assignments(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Haven');
        $site = $this->site($customer['id'], 'Amsterdam');
        $lead = $this->employee('Casey', 'Auer');
        $assistant = $this->employee('Rae', 'Carroll');
        $maintenance = $this->maintenance($customer['id'], $site['id'], 'HVAC onderhoud');
        $order = $this->linkedOrder($maintenance['id'], $customer['id'], $site['id'], 'HVAC onderhoud');

        $visitId = $this->visit($order['id'], '2026-12-21 08:00:00', '2026-12-21 10:30:00');
        $this->assign($order['id'], $visitId, $lead->id, 'lead');
        $this->assign($order['id'], $visitId, $assistant->id, 'assistant');

        $payload = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27')
            ->assertSuccessful()
            ->json('data');

        $this->assertCount(1, $payload['visits']);
        $visit = $payload['visits'][0];
        $this->assertSame($visitId, $visit['id']);
        $this->assertSame('scheduled', $visit['status']);
        $this->assertSame('2026-12-21', $visit['local_date']);
        $this->assertStringContainsString('2026-12-21T08:00:00', (string) $visit['planned_start']);
        $this->assertStringContainsString('2026-12-21T10:30:00', (string) $visit['planned_end']);
        $this->assertNull($visit['actual_start']);
        $this->assertSame($order['id'], $visit['work_order']['id']);
        $this->assertSame($order['number'], $visit['work_order']['number']);
        $this->assertSame($maintenance['id'], $visit['planned_maintenances'][0]['id']);
        $this->assertSame('Haven', $visit['customer']['name']);
        $this->assertSame('Amsterdam', $visit['service_site']['name']);
        $this->assertCount(2, $visit['employees']);
        $this->assertFalse($visit['unassigned']);
        $this->assertSame(1, $payload['summary']['scheduled']);
        $this->assertSame(1, $payload['summary']['total']);
        $this->assertSame(0, $payload['summary']['unassigned']);
        $this->assertArrayNotHasKey('email', $visit['employees'][0]);
        $this->assertArrayNotHasKey('phone', $visit['employees'][0]);
        $this->assertArrayNotHasKey('date_of_birth', $visit['employees'][0]);
        $this->assertArrayNotHasKey('business_email', $visit['employees'][0]);
    }

    public function test_unassigned_visit_corrective_work_and_unplanned_maintenance_stay_distinct(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Rivier');
        $site = $this->site($customer['id'], 'Utrecht');

        $unplanned = $this->maintenance($customer['id'], $site['id'], 'Nog zonder opdracht');
        $linkedWithoutVisit = $this->maintenance($customer['id'], $site['id'], 'Opdracht zonder bezoek');
        $this->linkedOrder($linkedWithoutVisit['id'], $customer['id'], $site['id'], 'Opdracht zonder bezoek');

        $scheduled = $this->maintenance($customer['id'], $site['id'], 'Ingepland zonder monteur');
        $scheduledOrder = $this->linkedOrder($scheduled['id'], $customer['id'], $site['id'], 'Ingepland zonder monteur');
        $unassignedVisitId = $this->visit($scheduledOrder['id'], '2026-12-22 09:00:00', '2026-12-22 11:00:00');

        $corrective = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Storing pomp',
            'type' => 'repair',
        ]))->assertSuccessful()->json('data');
        $this->visit($corrective['id'], '2026-12-22 13:00:00', '2026-12-22 15:00:00');

        $payload = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27')
            ->assertSuccessful()
            ->json('data');

        $this->assertCount(1, $payload['visits']);
        $this->assertSame($unassignedVisitId, $payload['visits'][0]['id']);
        $this->assertTrue($payload['visits'][0]['unassigned']);
        $this->assertSame([], $payload['visits'][0]['employees']);
        $this->assertSame(1, $payload['summary']['unassigned']);
        $this->assertSame(1, $payload['summary']['total']);

        $unplannedIds = collect($payload['unplanned'])->pluck('id')->all();
        $this->assertContains($unplanned['id'], $unplannedIds);
        $this->assertContains($linkedWithoutVisit['id'], $unplannedIds);
        $this->assertNotContains($scheduled['id'], $unplannedIds);

        $states = collect($payload['unplanned'])->keyBy('id');
        $this->assertSame('no_work_order', $states[$unplanned['id']]['planning_state']);
        $this->assertSame('no_visit', $states[$linkedWithoutVisit['id']]['planning_state']);
        $this->assertNotNull($states[$linkedWithoutVisit['id']]['work_order']['id']);
    }

    public function test_filters_date_boundaries_and_duplicate_links_keep_unique_visits(): void
    {
        $this->actingAsSuperAdmin();
        $haven = $this->customer('Haven');
        $polder = $this->customer('Polder');
        $amsterdam = $this->site($haven['id'], 'Amsterdam');
        $rotterdam = $this->site($polder['id'], 'Rotterdam');
        $employee = $this->employee('Milan', 'de Leeuw');
        $otherEmployee = $this->employee('Jan', 'Koster');

        $first = $this->maintenance($haven['id'], $amsterdam['id'], 'Eerste onderhoud');
        $second = $this->maintenance($haven['id'], $amsterdam['id'], 'Tweede onderhoud');
        $order = $this->linkedOrder($first['id'], $haven['id'], $amsterdam['id'], 'Gedeelde opdracht');
        $this->postJson('/api/v1/planned-maintenances/'.$second['id'].'/work-orders', [
            'work_order_id' => $order['id'],
        ])->assertSuccessful();

        $visitId = $this->visit($order['id'], '2026-12-23 08:00:00', '2026-12-23 10:00:00');
        $this->assign($order['id'], $visitId, $employee->id, 'technician');

        $other = $this->maintenance($polder['id'], $rotterdam['id'], 'Polder onderhoud');
        $otherOrder = $this->linkedOrder($other['id'], $polder['id'], $rotterdam['id'], 'Polder onderhoud');
        $otherVisitId = $this->visit($otherOrder['id'], '2026-12-24 09:00:00', '2026-12-24 11:00:00');
        $this->assign($otherOrder['id'], $otherVisitId, $otherEmployee->id, 'technician');

        $boundary = $this->maintenance($haven['id'], $amsterdam['id'], 'Middernacht');
        $boundaryOrder = $this->linkedOrder($boundary['id'], $haven['id'], $amsterdam['id'], 'Middernacht');
        $boundaryVisitId = $this->visit($boundaryOrder['id'], '2026-12-20 23:30:00', '2026-12-21 01:00:00');

        $dst = $this->maintenance($haven['id'], $amsterdam['id'], 'Zomertijd');
        $dstOrder = $this->linkedOrder($dst['id'], $haven['id'], $amsterdam['id'], 'Zomertijd');
        $dstVisitId = $this->visit($dstOrder['id'], '2026-03-28 23:30:00', '2026-03-29 01:00:00');

        $stillOpen = $this->maintenance($haven['id'], $amsterdam['id'], 'Nog niet ingepland');

        $week = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27')
            ->assertSuccessful()
            ->json('data');
        $weekIds = collect($week['visits'])->pluck('id')->all();
        $this->assertContains($visitId, $weekIds);
        $this->assertContains($otherVisitId, $weekIds);
        $this->assertContains($boundaryVisitId, $weekIds);
        $this->assertSame(1, collect($week['visits'])->where('id', $visitId)->count());
        $this->assertCount(2, collect($week['visits'])->firstWhere('id', $visitId)['planned_maintenances']);
        $this->assertSame('2026-12-21', collect($week['visits'])->firstWhere('id', $boundaryVisitId)['local_date']);

        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-20&to=2026-12-20')
            ->assertSuccessful()
            ->assertJsonPath('data.visits', []);

        $customerFiltered = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27&customer_id='.$haven['id'])
            ->assertSuccessful()
            ->json('data.visits');
        $this->assertEqualsCanonicalizing([$visitId, $boundaryVisitId], collect($customerFiltered)->pluck('id')->all());

        $siteFiltered = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27&service_site_id='.$rotterdam['id'])
            ->assertSuccessful()
            ->json('data.visits');
        $this->assertSame([$otherVisitId], collect($siteFiltered)->pluck('id')->all());

        $employeeFiltered = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27&employee_id='.$employee->id)
            ->assertSuccessful()
            ->json('data');
        $this->assertSame([$visitId], collect($employeeFiltered['visits'])->pluck('id')->all());
        $this->assertContains($stillOpen['id'], collect($employeeFiltered['unplanned'])->pluck('id')->all());

        $combined = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27&customer_id='.$haven['id'].'&service_site_id='.$amsterdam['id'].'&employee_id='.$employee->id.'&status=scheduled')
            ->assertSuccessful()
            ->json('data.visits');
        $this->assertSame([$visitId], collect($combined)->pluck('id')->all());

        $dstPayload = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-03-29&to=2026-03-29')
            ->assertSuccessful()
            ->json('data.visits');
        $this->assertSame([$dstVisitId], collect($dstPayload)->pluck('id')->all());
        $this->assertSame('2026-03-29', $dstPayload[0]['local_date']);

        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-03-28&to=2026-03-28')
            ->assertSuccessful()
            ->assertJsonMissing(['id' => $dstVisitId]);
    }

    public function test_status_filter_uses_visit_status_and_completed_work_orders_do_not_hide_visits(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Kade');
        $site = $this->site($customer['id'], 'Leiden');
        $employee = $this->employee('Lotte', 'Visser');
        $maintenance = $this->maintenance($customer['id'], $site['id'], 'Jaarlijkse inspectie');
        $order = $this->linkedOrder($maintenance['id'], $customer['id'], $site['id'], 'Jaarlijkse inspectie');
        $visitId = $this->visit($order['id'], '2026-12-25 08:00:00', '2026-12-25 10:00:00');
        $this->assign($order['id'], $visitId, $employee->id, 'inspector');

        $this->postJson("/api/v1/work-orders/{$order['id']}/visits/{$visitId}/status", [
            'status' => 'in_progress',
        ])->assertSuccessful();

        $inProgress = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27&status=in_progress')
            ->assertSuccessful()
            ->json('data');
        $this->assertSame([$visitId], collect($inProgress['visits'])->pluck('id')->all());
        $this->assertSame('in_progress', $inProgress['visits'][0]['status']);
        $this->assertNotNull($inProgress['visits'][0]['actual_start']);
        $this->assertSame(1, $inProgress['summary']['in_progress']);

        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27&status=scheduled')
            ->assertSuccessful()
            ->assertJsonPath('data.visits', []);

        $laterVisitId = $this->visit($order['id'], '2026-12-26 13:00:00', '2026-12-26 15:00:00');
        $this->postJson("/api/v1/work-orders/{$order['id']}/visits/{$visitId}/status", [
            'status' => 'completed',
            'completion_notes' => 'Inspectie afgerond',
        ])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$order['id']}/status", [
            'status' => 'completed',
            'resolution' => 'Installatie gecontroleerd.',
        ])->assertSuccessful();

        $afterClose = $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27')
            ->assertSuccessful()
            ->json('data');
        $ids = collect($afterClose['visits'])->pluck('id')->all();
        $this->assertContains($visitId, $ids);
        $this->assertContains($laterVisitId, $ids);
        $this->assertSame('completed', collect($afterClose['visits'])->firstWhere('id', $visitId)['status']);
        $this->assertSame('scheduled', collect($afterClose['visits'])->firstWhere('id', $laterVisitId)['status']);
        $this->assertSame(1, $afterClose['summary']['completed']);
        $this->assertSame(1, $afterClose['summary']['scheduled']);
        $this->assertNotContains($maintenance['id'], collect($afterClose['unplanned'])->pluck('id')->all());
    }

    public function test_calendar_rejects_an_oversized_range_and_does_not_treat_calendar_as_an_id(): void
    {
        $this->actingAsSuperAdmin();

        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-01-01&to=2026-03-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to']);

        $this->getJson('/api/v1/planned-maintenances/calendar')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from', 'to']);

        $this->assertSame(0, ServiceVisit::query()->count());
    }

    public function test_filters_cannot_bypass_authorization(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Poort');
        $site = $this->site($customer['id'], 'Zwolle');
        $maintenance = $this->maintenance($customer['id'], $site['id'], 'Poort onderhoud');
        $order = $this->linkedOrder($maintenance['id'], $customer['id'], $site['id'], 'Poort onderhoud');
        $this->visit($order['id'], '2026-12-21 08:00:00', '2026-12-21 09:00:00');

        $this->actingAsWith(['view planned_maintenances']);
        $this->getJson('/api/v1/planned-maintenances/calendar?from=2026-12-21&to=2026-12-27&customer_id='.$customer['id'])
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function maintenance(int $customerId, int $siteId, string $title, array $overrides = []): array
    {
        return $this->postJson('/api/v1/planned-maintenances', array_merge([
            'title' => $title,
            'description' => 'Periodiek onderhoud.',
            'customer_id' => $customerId,
            'service_site_id' => $siteId,
            'planned_date' => '2026-12-22',
            'notes' => null,
        ], $overrides))->assertSuccessful()->json('data');
    }

    /**
     * @return array<string, mixed>
     */
    private function linkedOrder(int $maintenanceId, int $customerId, int $siteId, string $title): array
    {
        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customerId, $siteId, [
            'title' => $title,
            'type' => 'maintenance',
            'source' => 'internal',
        ]))->assertSuccessful()->json('data');

        $this->postJson('/api/v1/planned-maintenances/'.$maintenanceId.'/work-orders', [
            'work_order_id' => $order['id'],
        ])->assertSuccessful();

        return $order;
    }

    private function visit(int $orderId, string $start, string $end): int
    {
        $visits = $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => $start,
            'planned_end' => $end,
        ])->assertSuccessful()->json('data.visits');

        return (int) collect($visits)->last()['id'];
    }

    private function assign(int $orderId, int $visitId, int $employeeId, string $role): void
    {
        $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $employeeId,
            'role' => $role,
        ])->assertSuccessful();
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
            'reference' => 'PMC-'.$name,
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
