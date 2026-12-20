<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EmergencyIntakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_telephone_request_can_become_an_urgent_work_order_and_be_completed(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Spoedhaven');
        $site = $this->site($customer['id'], 'Maasvlakte');

        $request = $this->postJson('/api/v1/service-requests', [
            'title' => 'Wateroverlast in de technische ruimte',
            'description' => 'Er staat water bij de verdeelinrichting.',
            'customer_id' => $customer['id'],
            'service_site_id' => $site['id'],
            'reporter_name' => 'Noor de Wit',
            'reporter_phone' => '0611122233',
            'channel' => 'phone',
        ])->assertSuccessful()->json('data');

        $this->assertSame('phone', $request['channel']);
        $this->postJson('/api/v1/service-requests/'.$request['id'].'/status', ['status' => 'in_review'])
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'in_review');

        $order = $this->postJson('/api/v1/work-orders', [
            'title' => $request['title'],
            'description' => $request['description'],
            'customer_id' => $customer['id'],
            'service_site_id' => $site['id'],
            'contact_name' => $request['reporter_name'],
            'contact_phone' => $request['reporter_phone'],
            'type' => 'repair',
            'priority' => 'urgent',
            'source' => 'phone',
        ])->assertSuccessful()->json('data');

        $this->assertSame('urgent', $order['priority']);
        $this->assertSame('phone', $order['source']);
        $this->assertSame('draft', $order['status']);
        $this->assertMatchesRegularExpression('/^WO-\d{4}-\d{6}$/', $order['number']);

        $linked = $this->postJson('/api/v1/service-requests/'.$request['id'].'/work-orders', [
            'work_order_id' => $order['id'],
        ])->assertSuccessful()->json('data');
        $this->assertSame('in_review', $linked['status']);
        $this->assertSame('urgent', $linked['work_orders'][0]['priority']);
        $this->assertSame($request['id'], $this->getJson('/api/v1/work-orders/'.$order['id'])->json('data.service_requests.0.id'));

        $normal = $this->postJson('/api/v1/work-orders', [
            'title' => 'Gewone reparatie',
            'description' => 'Geen spoed.',
            'customer_id' => $customer['id'],
            'service_site_id' => $site['id'],
            'type' => 'repair',
            'priority' => 'normal',
            'source' => 'internal',
        ])->assertSuccessful()->json('data');

        $urgent = $this->getJson('/api/v1/work-orders?filter[priority]=urgent')->assertSuccessful()->json('data');
        $this->assertSame([$order['id']], array_column($urgent, 'id'));
        $this->assertNotContains($normal['id'], array_column($urgent, 'id'));

        $employee = $this->employee('Lina', 'Meijer');
        $second = $this->employee('Omar', 'Visser');
        $withVisit = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-18 14:00:00',
            'planned_end' => '2026-12-18 16:00:00',
        ])->assertSuccessful()->json('data');
        $visitId = $withVisit['visits'][0]['id'];
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitId.'/assignments', [
            'employee_id' => $employee->id,
            'role' => 'lead',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitId.'/assignments', [
            'employee_id' => $second->id,
            'role' => 'technician',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitId.'/status', [
            'status' => 'in_progress',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/tasks', [
            'title' => 'Ruimte veiligstellen',
        ])->assertSuccessful();
        $completedVisit = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitId.'/status', [
            'status' => 'completed',
            'completion_notes' => 'Water weggepompt en installatie gecontroleerd.',
        ])->assertSuccessful()->json('data');
        $this->assertSame('in_progress', $completedVisit['status']);
        $this->assertSame('completed', $completedVisit['visits'][0]['status']);

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/status', [
            'status' => 'completed',
            'resolution' => 'Lek gedicht en ruimte droog.',
        ])->assertSuccessful()->assertJsonPath('data.status', 'completed');

        $events = collect($this->getJson('/api/v1/work-orders/'.$order['id'].'/activity')->assertSuccessful()->json('data'))
            ->pluck('event');
        foreach (['created', 'visit_scheduled', 'employee_assigned', 'visit_completed', 'completed'] as $event) {
            $this->assertTrue($events->contains($event), $event);
        }

        $this->assertSame('in_review', ServiceRequest::query()->findOrFail($request['id'])->status->value);
        $detail = $this->getJson('/api/v1/work-orders/'.$order['id'])->assertSuccessful()->json('data');
        $this->assertSame('Spoedhaven', $detail['customer']['name']);
        $this->assertNotEmpty($detail['site_street']);
        $this->assertSame('Er staat water bij de verdeelinrichting.', $detail['description']);
        $this->assertNotSame('', $detail['assignee_names']);
    }

    public function test_an_urgent_work_order_can_keep_a_follow_up_visit(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Nachtwacht');
        $site = $this->site($customer['id'], 'Waalhaven');
        $order = $this->postJson('/api/v1/work-orders', [
            'title' => 'Storing noodverlichting',
            'description' => 'Eerst diagnose, daarna herstel.',
            'customer_id' => $customer['id'],
            'service_site_id' => $site['id'],
            'type' => 'repair',
            'priority' => 'urgent',
            'source' => 'phone',
        ])->assertSuccessful()->json('data');

        $first = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-18 18:00:00',
            'planned_end' => '2026-12-18 19:00:00',
        ])->assertSuccessful()->json('data.visits.0.id');
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$first.'/status', ['status' => 'in_progress'])
            ->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$first.'/status', [
            'status' => 'completed',
            'completion_notes' => 'Voeding gemeten, onderdeel nodig.',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/materials', [
            'name' => 'Noodverlichtingsarmatuur',
            'unit' => 'stuks',
            'planned_quantity' => 1,
        ])->assertSuccessful();
        $afterSecond = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-19 09:00:00',
            'planned_end' => '2026-12-19 11:00:00',
        ])->assertSuccessful()->json('data');

        $this->assertSame('urgent', $afterSecond['priority']);
        $this->assertSame('in_progress', $afterSecond['status']);
        $this->assertCount(2, $afterSecond['visits']);
        $this->assertSame('completed', $afterSecond['visits'][0]['status']);
        $this->assertSame('scheduled', $afterSecond['visits'][1]['status']);
        $this->assertSame('Noodverlichtingsarmatuur', $afterSecond['materials'][0]['name']);

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/status', [
            'status' => 'completed',
            'resolution' => 'Diagnose afgerond, herstel gepland.',
        ])->assertSuccessful()->assertJsonPath('data.status', 'completed');
        $closed = $this->getJson('/api/v1/work-orders/'.$order['id'])->assertSuccessful()->json('data');
        $this->assertSame('scheduled', $closed['visits'][1]['status']);
        $this->assertSame(0, ServiceRequest::query()->count());
        $this->assertSame(1, WorkOrder::query()->count());
    }

    public function test_urgent_work_still_respects_existing_permissions(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Rechten');
        $site = $this->site($customer['id'], 'Botlek');
        $order = $this->postJson('/api/v1/work-orders', [
            'title' => 'Spoed zonder rechten',
            'customer_id' => $customer['id'],
            'service_site_id' => $site['id'],
            'type' => 'repair',
            'priority' => 'urgent',
            'source' => 'phone',
        ])->assertSuccessful()->json('data');

        $this->actingAsColleague();
        $this->getJson('/api/v1/work-orders?filter[priority]=urgent')->assertForbidden();
        $this->postJson('/api/v1/work-orders', [
            'title' => 'Mag niet',
            'customer_id' => $customer['id'],
            'service_site_id' => $site['id'],
            'type' => 'repair',
            'priority' => 'urgent',
            'source' => 'phone',
        ])->assertForbidden();

        $this->actingAsWith(['view work_orders']);
        $this->getJson('/api/v1/work-orders?filter[priority]=urgent')
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', $order['id']);
        $this->postJson('/api/v1/work-orders', [
            'title' => 'Mag niet aanmaken',
            'customer_id' => $customer['id'],
            'service_site_id' => $site['id'],
            'type' => 'repair',
            'priority' => 'urgent',
            'source' => 'phone',
        ])->assertForbidden();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-18 20:00:00',
            'planned_end' => '2026-12-18 21:00:00',
        ])->assertForbidden();

        $this->actingAsWith(['manage work order visits']);
        $visitId = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-18 20:00:00',
            'planned_end' => '2026-12-18 21:00:00',
        ])->assertSuccessful()->json('data.visits.0.id');
        $employee = $this->employee('Sara', 'Bos');
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$visitId.'/assignments', [
            'employee_id' => $employee->id,
            'role' => 'technician',
        ])->assertForbidden();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/status', [
            'status' => 'completed',
            'resolution' => 'Niet toegestaan.',
        ])->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function customer(string $name): array
    {
        return $this->postJson('/api/v1/customers', [
            'name' => $name,
            'reference' => 'EM-'.$name,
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
