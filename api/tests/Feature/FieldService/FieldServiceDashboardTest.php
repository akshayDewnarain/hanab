<?php

namespace Tests\Feature\FieldService;

use Carbon\CarbonImmutable;
use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\FieldService\Enums\CustomerPortalAccessLevel;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\CustomerMembership;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FieldServiceDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(CarbonImmutable::parse('2026-12-19 10:00:00', 'Europe/Amsterdam')->utc());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guests_colleagues_and_portal_users_cannot_read_the_dashboard(): void
    {
        $this->getJson('/api/v1/field-service/dashboard')->assertUnauthorized();

        $this->actingAsColleague();
        $this->getJson('/api/v1/field-service/dashboard')->assertForbidden();

        $this->actingAsWith(['access field service']);
        $this->getJson('/api/v1/field-service/dashboard')->assertForbidden();

        $customer = Customer::factory()->create(['is_active' => true]);
        $portal = User::factory()->create(['employee_id' => null]);
        $portal->givePermissionTo(Permission::findOrCreate('access customer portal', 'web'));
        CustomerMembership::query()->create([
            'user_id' => $portal->id,
            'customer_id' => $customer->id,
            'access_level' => CustomerPortalAccessLevel::CustomerManager,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($portal);
        $this->getJson('/api/v1/field-service/dashboard')->assertForbidden();
    }

    public function test_a_user_without_an_employee_receives_a_permission_scoped_general_dashboard(): void
    {
        $user = $this->actingAsWith(['view work_orders']);
        $this->assertNull($user->employee_id);

        $this->getJson('/api/v1/field-service/dashboard')
            ->assertSuccessful()
            ->assertJsonPath('data.mode', 'general')
            ->assertJsonPath('data.missing_employee', true)
            ->assertJsonPath('data.limited_access', false)
            ->assertJsonPath('data.employee', null)
            ->assertJsonPath('data.stats.visits_today', 0)
            ->assertJsonPath('data.stats.open_work_orders', 0)
            ->assertJsonPath('data.stats.upcoming_visits', 0)
            ->assertJsonPath('data.stats.unassigned_visits', 0)
            ->assertJsonPath('data.stats.completed_visits_this_week', 0)
            ->assertJsonPath('data.today_visits', [])
            ->assertJsonPath('data.upcoming_visits', [])
            ->assertJsonPath('data.unassigned_visits', [])
            ->assertJsonPath('data.work_orders', [])
            ->assertJsonPath('data.recent_assignments', [])
            ->assertJsonPath('data.activity', []);
    }

    public function test_the_dashboard_uses_the_linked_employee_and_hides_other_assignments(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $other = $this->employee('Lisa', 'Bakker');
        $user = $this->actingAsWith(['view work_orders', 'manage work order visits', 'assign work order employees', 'create work_orders', 'create customers', 'create service_sites', 'manage work order tasks']);
        $user->employee_id = $owner->id;
        $user->save();

        $customer = $this->customer('Haven');
        $site = $this->site($customer['id'], 'Amsterdam');
        $ownOrder = $this->order($customer['id'], $site['id'], 'Eigen opdracht');
        $otherOrder = $this->order($customer['id'], $site['id'], 'Andere opdracht');

        $ownVisit = $this->visit($ownOrder['id'], '2026-12-19 13:00:00', '2026-12-19 16:00:00');
        $otherVisit = $this->visit($otherOrder['id'], '2026-12-19 08:00:00', '2026-12-19 10:00:00');
        $this->assign($ownOrder['id'], $ownVisit, $owner->id);
        $this->assign($otherOrder['id'], $otherVisit, $other->id);

        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertSame('personal', $payload['mode']);
        $this->assertFalse($payload['missing_employee']);
        $this->assertSame($owner->id, $payload['employee']['id']);
        $this->assertSame('Teun', $payload['display_name']);
        $this->assertArrayNotHasKey('email', $payload['employee']);
        $this->assertArrayNotHasKey('phone', $payload['employee']);
        $this->assertSame(1, $payload['stats']['visits_today']);
        $this->assertCount(1, $payload['today_visits']);
        $this->assertSame($ownVisit, $payload['today_visits'][0]['id']);
        $this->assertSame($ownOrder['id'], $payload['work_orders'][0]['id']);
        $this->assertNotContains($otherOrder['id'], collect($payload['work_orders'])->pluck('id')->all());
        $this->assertSame($user->employee_id, $payload['employee']['id']);
    }

    public function test_removed_assignments_are_excluded_and_shared_visits_are_counted_once(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $partner = $this->employee('Lisa', 'Bakker');
        $user = $this->actingAsManager($owner);

        $customer = $this->customer('Rijn');
        $site = $this->site($customer['id'], 'Utrecht');
        $order = $this->order($customer['id'], $site['id'], 'Gedeeld bezoek');
        $kept = $this->visit($order['id'], '2026-12-19 09:00:00', '2026-12-19 11:00:00');
        $removed = $this->visit($order['id'], '2026-12-19 13:00:00', '2026-12-19 15:00:00');
        $this->assign($order['id'], $kept, $owner->id);
        $this->assign($order['id'], $kept, $partner->id);
        $assignmentId = $this->assign($order['id'], $removed, $owner->id);
        $this->deleteJson("/api/v1/work-orders/{$order['id']}/assignments/{$assignmentId}")->assertSuccessful();

        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertSame(1, $payload['stats']['visits_today']);
        $this->assertCount(1, $payload['today_visits']);
        $this->assertSame($kept, $payload['today_visits'][0]['id']);
        $this->assertCount(1, $payload['work_orders']);
        $this->assertSame($order['id'], $payload['work_orders'][0]['id']);
        $this->assertSame(1, $payload['stats']['active_work_orders']);
        $this->assertSame($user->employee_id, $owner->id);
    }

    public function test_multiple_visits_on_one_work_order_do_not_duplicate_the_order(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $this->actingAsManager($owner);
        $customer = $this->customer('Maas');
        $site = $this->site($customer['id'], 'Rotterdam');
        $order = $this->order($customer['id'], $site['id'], 'Twee bezoeken');
        $first = $this->visit($order['id'], '2026-12-19 08:00:00', '2026-12-19 10:00:00');
        $second = $this->visit($order['id'], '2026-12-19 13:00:00', '2026-12-19 15:00:00');
        $this->assign($order['id'], $first, $owner->id);
        $this->assign($order['id'], $second, $owner->id);

        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertSame(2, $payload['stats']['visits_today']);
        $this->assertCount(2, $payload['today_visits']);
        $this->assertCount(1, $payload['work_orders']);
        $this->assertSame(1, $payload['stats']['active_work_orders']);
        $this->assertSame(2, $payload['work_orders'][0]['visit_count']);
    }

    public function test_today_visits_respect_amsterdam_day_boundaries(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $this->actingAsManager($owner);
        $customer = $this->customer('IJssel');
        $site = $this->site($customer['id'], 'Zwolle');
        $order = $this->order($customer['id'], $site['id'], 'Grensbezoek');

        $lateYesterdayUtc = $this->visit($order['id'], '2026-12-18 23:30:00', '2026-12-19 00:30:00');
        $lateTodayUtc = $this->visit($order['id'], '2026-12-19 23:30:00', '2026-12-20 00:30:00');
        $this->assign($order['id'], $lateYesterdayUtc, $owner->id);
        $this->assign($order['id'], $lateTodayUtc, $owner->id);

        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertSame('2026-12-19', $payload['local_date']);
        $this->assertSame('Europe/Amsterdam', $payload['timezone']);
        $this->assertSame(1, $payload['stats']['visits_today']);
        $this->assertSame($lateYesterdayUtc, $payload['today_visits'][0]['id']);
        $this->assertSame('2026-12-19', $payload['today_visits'][0]['local_date']);
        $this->assertNotContains($lateTodayUtc, collect($payload['today_visits'])->pluck('id')->all());
    }

    public function test_completed_visit_counts_use_recorded_actual_end_and_ignore_work_order_completion(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $this->actingAsManager($owner);
        $customer = $this->customer('Waal');
        $site = $this->site($customer['id'], 'Nijmegen');

        $completedOrder = $this->order($customer['id'], $site['id'], 'Afgerond bezoek');
        $completedVisit = $this->visit($completedOrder['id'], '2026-12-18 09:00:00', '2026-12-18 11:00:00');
        $this->assign($completedOrder['id'], $completedVisit, $owner->id);
        $this->postJson("/api/v1/work-orders/{$completedOrder['id']}/visits/{$completedVisit}/status", ['status' => 'in_progress'])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$completedOrder['id']}/visits/{$completedVisit}/status", ['status' => 'completed'])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$completedOrder['id']}/status", [
            'status' => 'completed',
            'resolution' => 'Bezoek afgerond.',
        ])->assertSuccessful();

        $openOrder = $this->order($customer['id'], $site['id'], 'Open opdracht');
        $openVisit = $this->visit($openOrder['id'], '2026-12-19 09:00:00', '2026-12-19 11:00:00');
        $this->assign($openOrder['id'], $openVisit, $owner->id);
        $this->postJson("/api/v1/work-orders/{$openOrder['id']}/status", ['status' => 'planned'])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$openOrder['id']}/status", [
            'status' => 'in_progress',
        ])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$openOrder['id']}/status", [
            'status' => 'completed',
            'resolution' => 'Werkopdracht afgerond, bezoek blijft open.',
        ])->assertSuccessful();

        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertSame(1, $payload['stats']['completed_visits_this_week']);
        $this->assertSame(0, $payload['stats']['active_work_orders']);
        $this->assertSame([], $payload['work_orders']);
        $this->assertNotNull(ServiceVisit::query()->find($completedVisit)?->actual_end);
        $this->assertSame('completed', WorkOrder::query()->find($openOrder['id'])?->status?->value);
        $this->assertSame('scheduled', ServiceVisit::query()->find($openVisit)?->status?->value);
    }

    public function test_open_task_counts_use_existing_statuses_and_are_not_personally_assigned(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $this->actingAsManager($owner);
        $customer = $this->customer('Lek');
        $site = $this->site($customer['id'], 'Culemborg');
        $order = $this->order($customer['id'], $site['id'], 'Taken op opdracht');
        $visit = $this->visit($order['id'], '2026-12-19 09:00:00', '2026-12-19 11:00:00');
        $this->assign($order['id'], $visit, $owner->id);
        $this->postJson("/api/v1/work-orders/{$order['id']}/tasks", ['title' => 'Open taak', 'service_visit_id' => $visit])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$order['id']}/tasks", ['title' => 'Tweede taak'])->assertSuccessful();
        $taskId = $this->getJson("/api/v1/work-orders/{$order['id']}")->json('data.tasks.1.id');
        $this->postJson("/api/v1/work-orders/{$order['id']}/tasks/{$taskId}/complete")->assertSuccessful();

        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertSame(1, $payload['stats']['open_tasks']);
        $this->assertSame(2, $payload['tasks']['total']);
        $this->assertSame(1, $payload['tasks']['completed']);
        $this->assertSame(1, $payload['tasks']['open']);
        $this->assertSame('open', $payload['tasks']['next'][0]['status']);
        $this->assertArrayNotHasKey('employee_id', $payload['tasks']['next'][0]);
        $this->assertArrayNotHasKey('assignee', $payload['tasks']['next'][0]);
        $this->assertTrue($payload['tasks']['next'][0]['can_complete']);
        $this->assertSame($visit, $payload['tasks']['next'][0]['visit']['id']);
        $this->assertNotContains('in_progress', collect($payload['tasks']['next'])->pluck('status')->all());
    }

    public function test_task_completion_still_uses_the_existing_permission_and_closed_order_rules(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $viewer = $this->actingAsWith(['view work_orders']);
        $viewer->employee_id = $owner->id;
        $viewer->save();

        $this->actingAsSuperAdmin();
        $customer = $this->customer('Spaarne');
        $site = $this->site($customer['id'], 'Haarlem');
        $order = $this->order($customer['id'], $site['id'], 'Afgesloten taken');
        $visit = $this->visit($order['id'], '2026-12-19 09:00:00', '2026-12-19 11:00:00');
        $this->assign($order['id'], $visit, $owner->id);
        $this->postJson("/api/v1/work-orders/{$order['id']}/tasks", ['title' => 'Nog open'])->assertSuccessful();
        $taskId = $this->getJson("/api/v1/work-orders/{$order['id']}")->json('data.tasks.0.id');

        $this->actingAs($viewer);
        $this->postJson("/api/v1/work-orders/{$order['id']}/tasks/{$taskId}/complete")->assertForbidden();
        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');
        $this->assertFalse($payload['tasks']['next'][0]['can_complete']);

        $this->actingAsSuperAdmin();
        $this->postJson("/api/v1/work-orders/{$order['id']}/status", ['status' => 'cancelled'])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$order['id']}/tasks/{$taskId}/complete")->assertUnprocessable();
    }

    public function test_recent_activity_is_scoped_to_the_employee_work_orders(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $other = $this->employee('Lisa', 'Bakker');
        $this->actingAsManager($owner);
        $customer = $this->customer('Dommel');
        $site = $this->site($customer['id'], 'Eindhoven');
        $own = $this->order($customer['id'], $site['id'], 'Eigen activiteit');
        $foreign = $this->order($customer['id'], $site['id'], 'Andere activiteit');
        $ownVisit = $this->visit($own['id'], '2026-12-19 09:00:00', '2026-12-19 11:00:00');
        $foreignVisit = $this->visit($foreign['id'], '2026-12-19 12:00:00', '2026-12-19 14:00:00');
        $this->assign($own['id'], $ownVisit, $owner->id);
        $this->assign($foreign['id'], $foreignVisit, $other->id);

        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');
        $orderIds = collect($payload['activity'])->pluck('work_order_id')->unique()->all();

        $this->assertNotEmpty($payload['activity']);
        $this->assertSame([$own['id']], $orderIds);
        $this->assertSame($own['number'], $payload['activity'][0]['work_order_number']);
        $this->assertArrayHasKey('event', $payload['activity'][0]);
        $this->assertArrayNotHasKey('email', $payload['activity'][0]);
    }

    public function test_a_non_super_admin_with_field_service_access_can_read_only_personal_dashboard_data(): void
    {
        $owner = $this->employee('Noor', 'Visser');
        $user = $this->actingAsWith([
            'view work_orders',
            'manage work order visits',
            'assign work order employees',
            'create work_orders',
            'create customers',
            'create service_sites',
        ]);
        $user->employee_id = $owner->id;
        $user->save();

        $customer = $this->customer('Vecht');
        $site = $this->site($customer['id'], 'Ommen');
        $order = $this->order($customer['id'], $site['id'], 'Persoonlijk');
        $visit = $this->visit($order['id'], '2026-12-19 10:00:00', '2026-12-19 12:00:00');
        $this->assign($order['id'], $visit, $owner->id);

        $this->getJson('/api/v1/field-service/dashboard')
            ->assertSuccessful()
            ->assertJsonPath('data.employee.id', $owner->id)
            ->assertJsonPath('data.stats.visits_today', 1)
            ->assertJsonPath('data.work_orders.0.status', 'draft');

        $this->getJson('/api/v1/work-orders')
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', $order['id']);
    }

    public function test_super_admin_without_an_employee_does_not_receive_someone_elses_assignments(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $admin = $this->actingAsSuperAdmin();
        $this->assertNull($admin->employee_id);

        $customer = $this->customer('Berkel');
        $site = $this->site($customer['id'], 'Zutphen');
        $order = $this->order($customer['id'], $site['id'], 'Niet van admin');
        $visit = $this->visit($order['id'], '2026-12-19 10:00:00', '2026-12-19 12:00:00');
        $this->assign($order['id'], $visit, $owner->id);

        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertSame('general', $payload['mode']);
        $this->assertTrue($payload['missing_employee']);
        $this->assertSame([], $payload['today_visits']);
        $this->assertSame(0, $payload['stats']['visits_today']);
        $this->assertSame(1, $payload['stats']['open_work_orders']);
        $this->assertSame(1, $payload['stats']['upcoming_visits']);
        $this->assertSame($visit, $payload['upcoming_visits'][0]['id']);
        $this->assertSame($owner->id, $payload['upcoming_visits'][0]['employees'][0]['id']);
        $this->assertArrayNotHasKey('email', $payload['upcoming_visits'][0]['employees'][0]);
        $this->assertArrayNotHasKey('phone', $payload['upcoming_visits'][0]['employees'][0]);
    }

    public function test_general_kpis_count_distinct_authorized_records_and_ignore_planned_maintenance_dates(): void
    {
        $owner = $this->employee('Teun', 'Smit');
        $partner = $this->employee('Lisa', 'Bakker');
        $this->actingAsSuperAdmin();
        $customer = $this->customer('IJmeer');
        $site = $this->site($customer['id'], 'Almere');

        $open = $this->order($customer['id'], $site['id'], 'Open opdracht');
        $shared = $this->visit($open['id'], '2026-12-20 09:00:00', '2026-12-20 11:00:00');
        $this->assign($open['id'], $shared, $owner->id);
        $this->assign($open['id'], $shared, $partner->id);

        $unassignedOrder = $this->order($customer['id'], $site['id'], 'Nog toe te wijzen');
        $unassigned = $this->visit($unassignedOrder['id'], '2026-12-21 09:00:00', '2026-12-21 11:00:00');

        $laterOrder = $this->order($customer['id'], $site['id'], 'Buiten venster');
        $later = $this->visit($laterOrder['id'], '2026-12-27 09:00:00', '2026-12-27 11:00:00');

        $closed = $this->order($customer['id'], $site['id'], 'Afgeronde opdracht');
        $this->postJson("/api/v1/work-orders/{$closed['id']}/status", ['status' => 'cancelled'])->assertSuccessful();

        $completedOrder = $this->order($customer['id'], $site['id'], 'Afgerond bezoek');
        $completedVisit = $this->visit($completedOrder['id'], '2026-12-18 09:00:00', '2026-12-18 11:00:00');
        $this->assign($completedOrder['id'], $completedVisit, $owner->id);
        $this->postJson("/api/v1/work-orders/{$completedOrder['id']}/visits/{$completedVisit}/status", ['status' => 'in_progress'])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$completedOrder['id']}/visits/{$completedVisit}/status", ['status' => 'completed'])->assertSuccessful();

        $this->postJson('/api/v1/planned-maintenances', [
            'customer_id' => $customer['id'],
            'service_site_id' => $site['id'],
            'title' => 'Alleen gepland onderhoud',
            'description' => 'Nog geen bezoek.',
            'planned_date' => '2026-12-20',
        ])->assertSuccessful();

        $viewer = $this->actingAsWith(['view work_orders']);
        $this->assertNull($viewer->employee_id);

        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');
        $upcomingIds = collect($payload['upcoming_visits'])->pluck('id')->all();

        $this->assertSame('general', $payload['mode']);
        $this->assertSame(4, $payload['stats']['open_work_orders']);
        $this->assertSame(2, $payload['stats']['upcoming_visits']);
        $this->assertSame(2, $payload['stats']['unassigned_visits']);
        $this->assertSame(1, $payload['stats']['completed_visits_this_week']);
        $this->assertContains($shared, $upcomingIds);
        $this->assertContains($unassigned, $upcomingIds);
        $this->assertNotContains($later, $upcomingIds);
        $this->assertCount(2, collect($payload['upcoming_visits'])->firstWhere('id', $shared)['employees']);
        $this->assertTrue(collect($payload['upcoming_visits'])->firstWhere('id', $unassigned)['unassigned']);
        $this->assertSame([$unassigned, $later], collect($payload['unassigned_visits'])->pluck('id')->all());
        $this->assertTrue(collect($payload['unassigned_visits'])->every(fn (array $visit): bool => $visit['unassigned'] === true && $visit['status'] === 'scheduled'));
        $this->assertSame(4, count($payload['work_orders']));
        $this->assertNotContains($closed['id'], collect($payload['work_orders'])->pluck('id')->all());
    }

    public function test_general_upcoming_visits_and_completed_counts_respect_amsterdam_boundaries(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Markermeer');
        $site = $this->site($customer['id'], 'Lelystad');
        $order = $this->order($customer['id'], $site['id'], 'Tijdzone');

        $lateYesterdayUtc = $this->visit($order['id'], '2026-12-18 23:30:00', '2026-12-19 00:30:00');
        $windowEndUtc = $this->visit($order['id'], '2026-12-25 23:30:00', '2026-12-26 00:30:00');
        $afterWindowUtc = $this->visit($order['id'], '2026-12-26 00:30:00', '2026-12-26 02:00:00');

        $completed = $this->visit($order['id'], '2026-12-14 09:00:00', '2026-12-14 11:00:00');
        $this->postJson("/api/v1/work-orders/{$order['id']}/visits/{$completed}/status", ['status' => 'in_progress'])->assertSuccessful();
        $this->postJson("/api/v1/work-orders/{$order['id']}/visits/{$completed}/status", ['status' => 'completed'])->assertSuccessful();
        ServiceVisit::query()->whereKey($completed)->update(['actual_end' => '2026-12-13 22:30:00']);

        $this->actingAsWith(['view work_orders']);
        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');
        $upcomingIds = collect($payload['upcoming_visits'])->pluck('id')->all();

        $this->assertSame('2026-12-19', $payload['local_date']);
        $this->assertContains($lateYesterdayUtc, $upcomingIds);
        $this->assertNotContains($windowEndUtc, $upcomingIds);
        $this->assertNotContains($afterWindowUtc, $upcomingIds);
        $this->assertSame(0, $payload['stats']['completed_visits_this_week']);

        ServiceVisit::query()->whereKey($completed)->update(['actual_end' => '2026-12-13 23:30:00']);
        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');
        $this->assertSame(1, $payload['stats']['completed_visits_this_week']);
    }

    public function test_recent_assignments_are_newest_first_and_exclude_removed_rows(): void
    {
        $first = $this->employee('Teun', 'Smit');
        $second = $this->employee('Lisa', 'Bakker');
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Veluwe');
        $site = $this->site($customer['id'], 'Apeldoorn');
        $order = $this->order($customer['id'], $site['id'], 'Toewijzingen');
        $visit = $this->visit($order['id'], '2026-12-20 09:00:00', '2026-12-20 11:00:00');
        $removedId = $this->assign($order['id'], $visit, $first->id);
        $this->deleteJson("/api/v1/work-orders/{$order['id']}/assignments/{$removedId}")->assertSuccessful();
        Carbon::setTestNow(CarbonImmutable::parse('2026-12-19 10:05:00', 'Europe/Amsterdam')->utc());
        $keptId = $this->assign($order['id'], $visit, $second->id);

        $this->actingAsWith(['view work_orders']);
        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertCount(1, $payload['recent_assignments']);
        $this->assertSame($keptId, $payload['recent_assignments'][0]['id']);
        $this->assertSame($second->id, $payload['recent_assignments'][0]['employee']['id']);
        $this->assertSame('Lisa Bakker', $payload['recent_assignments'][0]['employee']['name']);
        $this->assertSame($order['id'], $payload['recent_assignments'][0]['work_order']['id']);
        $this->assertNotEmpty($payload['recent_assignments'][0]['assigned_at']);
        $this->assertArrayNotHasKey('email', $payload['recent_assignments'][0]['employee']);
        $this->assertArrayNotHasKey('phone', $payload['recent_assignments'][0]['employee']);
        $this->assertSame(0, $payload['stats']['unassigned_visits']);
    }

    public function test_general_work_order_preview_keeps_planned_and_in_progress_records_available_to_filters(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('IJsselmeer');
        $site = $this->site($customer['id'], 'Hoorn');

        for ($index = 1; $index <= 12; $index++) {
            $order = $this->order($customer['id'], $site['id'], 'Concept '.$index);
            $this->postJson("/api/v1/work-orders/{$order['id']}/status", ['status' => 'planned'])->assertSuccessful();
            $this->postJson("/api/v1/work-orders/{$order['id']}/status", ['status' => 'in_progress'])->assertSuccessful();
            $this->postJson("/api/v1/work-orders/{$order['id']}/status", ['status' => 'on_hold'])->assertSuccessful();
        }

        $planned = $this->order($customer['id'], $site['id'], 'Geplande preview');
        $this->postJson("/api/v1/work-orders/{$planned['id']}/status", ['status' => 'planned'])->assertSuccessful();
        $progress = $this->order($customer['id'], $site['id'], 'Lopende preview');
        $this->postJson("/api/v1/work-orders/{$progress['id']}/status", ['status' => 'in_progress'])->assertSuccessful();

        Carbon::setTestNow(CarbonImmutable::parse('2026-12-19 11:00:00', 'Europe/Amsterdam')->utc());
        for ($index = 1; $index <= 12; $index++) {
            $recent = $this->order($customer['id'], $site['id'], 'Recent concept '.$index);
            WorkOrder::query()->whereKey($recent['id'])->update(['updated_at' => now()]);
        }

        $this->actingAsWith(['view work_orders']);
        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');
        $ids = collect($payload['work_orders'])->pluck('id')->all();

        $this->assertSame(26, $payload['work_order_counts']['active']);
        $this->assertSame(1, $payload['work_order_counts']['planned']);
        $this->assertSame(1, $payload['work_order_counts']['in_progress']);
        $this->assertContains($planned['id'], $ids);
        $this->assertContains($progress['id'], $ids);
        $this->assertNotContains('completed', collect($payload['work_orders'])->pluck('status')->all());
        $this->assertNotContains('cancelled', collect($payload['work_orders'])->pluck('status')->all());
    }

    public function test_unassigned_preview_prefers_upcoming_scheduled_visits(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Waddenzee');
        $site = $this->site($customer['id'], 'Harlingen');
        $pastOrder = $this->order($customer['id'], $site['id'], 'Verstreken bezoek');
        $past = $this->visit($pastOrder['id'], '2026-12-10 09:00:00', '2026-12-10 11:00:00');
        $soonOrder = $this->order($customer['id'], $site['id'], 'Aankomend bezoek');
        $soon = $this->visit($soonOrder['id'], '2026-12-21 09:00:00', '2026-12-21 11:00:00');

        $this->actingAsWith(['view work_orders']);
        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertSame(2, $payload['stats']['unassigned_visits']);
        $this->assertSame([$soon, $past], collect($payload['unassigned_visits'])->pluck('id')->all());
    }

    public function test_general_activity_is_limited_to_authorized_work_orders(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Dommelmeer');
        $site = $this->site($customer['id'], 'Den Bosch');
        $order = $this->order($customer['id'], $site['id'], 'Algemene activiteit');
        $this->visit($order['id'], '2026-12-20 09:00:00', '2026-12-20 11:00:00');

        $this->actingAsWith(['view work_orders']);
        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');
        $this->assertNotEmpty($payload['activity']);
        $this->assertSame([$order['id']], collect($payload['activity'])->pluck('work_order_id')->unique()->all());
        $this->assertArrayHasKey('actor', $payload['activity'][0]);
        $this->assertArrayNotHasKey('email', $payload['activity'][0]);

        $this->actingAsWith(['access field service']);
        $this->getJson('/api/v1/field-service/dashboard')->assertForbidden();
    }

    public function test_a_viewer_without_visit_management_cannot_mutate_visits_from_dashboard_context(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Grevelingen');
        $site = $this->site($customer['id'], 'Bruinisse');
        $order = $this->order($customer['id'], $site['id'], 'Alleen inzien');
        $visit = $this->visit($order['id'], '2026-12-20 09:00:00', '2026-12-20 11:00:00');

        $viewer = $this->actingAsWith(['view work_orders']);
        $payload = $this->getJson('/api/v1/field-service/dashboard')->assertSuccessful()->json('data');

        $this->assertFalse($payload['capabilities']['manage_visits']);
        $this->assertFalse($payload['capabilities']['assign_employees']);
        $this->assertFalse($payload['capabilities']['create_work_orders']);
        $this->postJson("/api/v1/work-orders/{$order['id']}/visits", [
            'planned_start' => '2026-12-21 09:00:00',
            'planned_end' => '2026-12-21 11:00:00',
        ])->assertForbidden();
        $this->postJson("/api/v1/work-orders/{$order['id']}/visits/{$visit}/assignments", [
            'employee_id' => $this->employee('Noor', 'Visser')->id,
            'role' => 'technician',
        ])->assertForbidden();
        $this->assertNull($viewer->employee_id);
    }

    private function actingAsManager(Employee $employee): User
    {
        $user = $this->actingAsWith([
            'view work_orders',
            'manage work order visits',
            'assign work order employees',
            'create work_orders',
            'create customers',
            'create service_sites',
            'manage work order tasks',
            'complete work orders',
            'cancel work orders',
            'update work_orders',
        ]);
        $user->employee_id = $employee->id;
        $user->save();

        return $user;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function actingAsWith(array $permissions): User
    {
        $user = User::factory()->create(['employee_id' => null]);
        if (! in_array('access field service', $permissions, true)) {
            $permissions[] = 'access field service';
        }
        foreach (array_unique($permissions) as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($user);

        return $user;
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
     * @return array<string, mixed>
     */
    private function customer(string $name): array
    {
        return $this->postJson('/api/v1/customers', [
            'name' => $name,
            'reference' => 'FSD-'.$name,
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
            'is_active' => true,
        ])->assertSuccessful()->json('data');
    }

    /**
     * @return array<string, mixed>
     */
    private function order(int $customerId, int $siteId, string $title): array
    {
        return $this->postJson('/api/v1/work-orders', [
            'title' => $title,
            'description' => 'Controle van de installatie.',
            'customer_id' => $customerId,
            'service_site_id' => $siteId,
            'type' => 'repair',
            'priority' => 'normal',
            'source' => 'phone',
        ])->assertSuccessful()->json('data');
    }

    private function visit(int $orderId, string $start, string $end): int
    {
        $visits = $this->postJson("/api/v1/work-orders/{$orderId}/visits", [
            'planned_start' => $start,
            'planned_end' => $end,
        ])->assertSuccessful()->json('data.visits');

        return (int) collect($visits)->last()['id'];
    }

    private function assign(int $orderId, int $visitId, int $employeeId): int
    {
        $assignments = $this->postJson("/api/v1/work-orders/{$orderId}/visits/{$visitId}/assignments", [
            'employee_id' => $employeeId,
            'role' => 'technician',
        ])->assertSuccessful()->json('data.visits');

        $visit = collect($assignments)->firstWhere('id', $visitId);

        return (int) collect($visit['assignments'] ?? [])->last()['id'];
    }
}
