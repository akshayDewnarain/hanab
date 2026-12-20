<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderFinding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkOrderFindingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_finding_can_be_registered_on_a_work_order_and_visit(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $customer = $this->customer('Meerwerk');
        $site = $this->site($customer['id'], 'Rotterdam');
        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Periodiek onderhoud',
            'type' => 'maintenance',
        ]))->assertSuccessful()->json('data');

        $withVisit = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-21 08:00:00',
            'planned_end' => '2026-12-21 12:00:00',
        ])->assertSuccessful()->json('data');
        $visitId = $withVisit['visits'][0]['id'];
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitId.'/status', [
            'status' => 'in_progress',
        ])->assertSuccessful();

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/tasks', [
            'title' => 'Pomp controleren',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/materials', [
            'name' => 'Afdichting',
            'unit' => 'stuks',
            'planned_quantity' => 1,
        ])->assertSuccessful();

        $created = $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Circulatiepomp vertoont lekkage',
            'description' => 'Tijdens het onderhoud lekt de pomp bij de asafdichting.',
            'service_visit_id' => $visitId,
        ])->assertSuccessful()->json('data');

        $this->assertSame('in_progress', $created['status']);
        $this->assertSame('in_progress', $created['visits'][0]['status']);
        $this->assertCount(1, $created['findings']);
        $this->assertSame('Circulatiepomp vertoont lekkage', $created['findings'][0]['title']);
        $this->assertSame($visitId, $created['findings'][0]['service_visit_id']);
        $this->assertSame($admin->name, $created['findings'][0]['created_by_name']);
        $this->assertSame(1, $created['visits'][0]['finding_count']);
        $this->assertSame('Circulatiepomp vertoont lekkage', $created['visits'][0]['findings'][0]['title']);
        $this->assertSame('Pomp controleren', $created['tasks'][0]['title']);
        $this->assertSame('Afdichting', $created['materials'][0]['name']);
        $this->assertSame([], $created['visits'][0]['assignments'] ?? []);

        $listed = $this->getJson('/api/v1/work-orders/'.$order['id'].'/findings')->assertSuccessful()->json('data');
        $this->assertCount(1, $listed);
        $this->assertSame('Circulatiepomp vertoont lekkage', $listed[0]['title']);

        $detail = $this->getJson('/api/v1/work-orders/'.$order['id'])->assertSuccessful()->json('data');
        $this->assertSame('Circulatiepomp vertoont lekkage', $detail['findings'][0]['title']);
        $this->assertSame($visitId, $detail['visits'][0]['findings'][0]['service_visit_id']);

        $events = collect($this->getJson('/api/v1/work-orders/'.$order['id'].'/activity')->assertSuccessful()->json('data'));
        $findingEvent = $events->firstWhere('event', 'finding_added');
        $this->assertNotNull($findingEvent);
        $this->assertSame($admin->name, $findingEvent['actor']);
        $this->assertSame('Circulatiepomp vertoont lekkage', $findingEvent['properties']['title']);
        $this->assertSame(1, Activity::query()->where('event', 'finding_added')->count());

        $withoutVisit = $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Later onderzoeken',
            'description' => 'De oorzaak is nog niet vastgesteld.',
        ])->assertSuccessful()->json('data');
        $this->assertCount(2, $withoutVisit['findings']);
        $this->assertNull($withoutVisit['findings'][1]['service_visit_id']);

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/status', [
            'status' => 'completed',
            'resolution' => 'Onderhoud uitgevoerd, bevinding vastgelegd.',
        ])->assertSuccessful()->assertJsonPath('data.status', 'completed');
        $this->assertSame('completed', WorkOrder::query()->findOrFail($order['id'])->status->value);
        $this->assertSame(2, WorkOrderFinding::query()->count());
    }

    public function test_a_finding_rejects_a_foreign_visit_and_closed_orders(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Controle');
        $site = $this->site($customer['id'], 'Utrecht');
        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data');
        $other = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Andere opdracht',
        ]))->assertSuccessful()->json('data');

        $foreignVisit = $this->postJson('/api/v1/work-orders/'.$other['id'].'/visits', [
            'planned_start' => '2026-12-22 09:00:00',
            'planned_end' => '2026-12-22 11:00:00',
        ])->assertSuccessful()->json('data.visits.0.id');

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Verkeerd bezoek',
            'service_visit_id' => $foreignVisit,
        ])->assertUnprocessable()->assertJsonValidationErrors(['service_visit_id']);
        $this->assertSame(0, WorkOrderFinding::query()->count());

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/status', ['status' => 'cancelled'])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Na annulering',
        ])->assertUnprocessable()->assertJsonValidationErrors(['work_order']);
        $this->assertSame(0, WorkOrderFinding::query()->count());
        $this->assertSame('cancelled', $this->getJson('/api/v1/work-orders/'.$order['id'])->json('data.status'));
    }

    public function test_findings_respect_existing_permissions(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Rechten');
        $site = $this->site($customer['id'], 'Delft');
        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data');
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Zichtbare bevinding',
        ])->assertSuccessful();

        $this->actingAsColleague();
        $this->getJson('/api/v1/work-orders/'.$order['id'].'/findings')->assertForbidden();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Mag niet',
        ])->assertForbidden();

        $this->actingAsWith(['view work_orders']);
        $this->getJson('/api/v1/work-orders/'.$order['id'].'/findings')
            ->assertSuccessful()
            ->assertJsonPath('data.0.title', 'Zichtbare bevinding');
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Mag niet aanmaken',
        ])->assertForbidden();

        $this->actingAsWith(['manage work order findings']);
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Wel toegestaan',
        ])->assertSuccessful()->assertJsonPath('data.findings.1.title', 'Wel toegestaan');
    }

    /**
     * @return array<string, mixed>
     */
    private function customer(string $name): array
    {
        return $this->postJson('/api/v1/customers', [
            'name' => $name,
            'reference' => 'WF04-'.$name,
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
