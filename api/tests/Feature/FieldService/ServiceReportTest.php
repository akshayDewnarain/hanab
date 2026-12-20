<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ServiceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_work_order_payload_can_present_a_multi_visit_service_report(): void
    {
        Storage::fake('local');
        $this->actingAsSuperAdmin();
        $diagnostic = $this->employee('Ada', 'Jansen');
        $repair = $this->employee('Bram', 'Vos');
        $customer = $this->customer('Rapport');
        $site = $this->site($customer['id'], 'Rotterdam');
        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Defecte circulatiepomp',
            'description' => 'Eerst diagnose, daarna herstel.',
            'type' => 'repair',
            'priority' => 'normal',
        ]))->assertSuccessful()->json('data');
        $this->assertMatchesRegularExpression('/^WO-\d{4}-\d{6}$/', $order['number']);
        $this->assertNull($order['resolution']);
        $this->assertNull($order['completed_at']);
        $this->assertSame('Rapport', $order['customer_name']);
        $this->assertSame('Rotterdam', $order['site_name']);

        $empty = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Nog zonder bezoek',
            'description' => null,
        ]))->assertSuccessful()->json('data');
        $this->assertSame([], $empty['visits']);
        $this->assertSame([], $empty['tasks']);
        $this->assertSame([], $empty['materials']);
        $this->assertSame([], $empty['findings']);
        $this->assertSame([], $empty['attachments']);

        $first = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-21 08:00:00',
            'planned_end' => '2026-12-21 12:00:00',
            'notes' => 'Diagnose op locatie',
        ])->assertSuccessful()->json('data.visits.0.id');
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$first.'/assignments', [
            'employee_id' => $diagnostic->id,
            'role' => 'technician',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$first.'/status', [
            'status' => 'in_progress',
        ])->assertSuccessful()->assertJsonPath('data.status', 'in_progress');
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/findings', [
            'title' => 'Afdichting is defect',
            'description' => 'De pomp lekt bij de as.',
            'service_visit_id' => $first,
        ])->assertSuccessful();
        $afterFirst = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$first.'/status', [
            'status' => 'completed',
            'completion_notes' => 'Diagnose afgerond.',
        ])->assertSuccessful()->json('data');
        $this->assertSame('in_progress', $afterFirst['status']);
        $this->assertNull($afterFirst['resolution']);

        $second = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-22 09:00:00',
            'planned_end' => '2026-12-22 13:00:00',
            'notes' => 'Afdichting vervangen',
        ])->assertSuccessful()->json('data.visits.1.id');
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits/'.$second.'/assignments', [
            'employee_id' => $repair->id,
            'role' => 'lead',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/tasks', [
            'title' => 'Afdichting plaatsen',
            'service_visit_id' => $second,
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/materials', [
            'name' => 'Pompafdichting',
            'unit' => 'stuks',
            'planned_quantity' => 1,
            'used_quantity' => 1,
            'service_visit_id' => $second,
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/materials', [
            'name' => 'Doek',
            'unit' => 'stuks',
            'planned_quantity' => 2,
            'used_quantity' => 0,
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-24 09:00:00',
            'planned_end' => '2026-12-24 11:00:00',
        ])->assertSuccessful();
        $this->postJson('/api/v1/work-orders/'.$order['id'].'/attachments', [
            'file' => UploadedFile::fake()->create('rapport.pdf', 20, 'application/pdf'),
        ])->assertSuccessful();

        $open = $this->getJson('/api/v1/work-orders/'.$order['id'])->assertSuccessful()->json('data');
        $this->assertSame('in_progress', $open['status']);
        $this->assertNull($open['completed_at']);
        $this->assertCount(3, $open['visits']);
        $this->assertSame('completed', $open['visits'][0]['status']);
        $this->assertSame('scheduled', $open['visits'][1]['status']);
        $this->assertSame('scheduled', $open['visits'][2]['status']);
        $this->assertSame($diagnostic->id, $open['visits'][0]['assignments'][0]['employee']['id']);
        $this->assertSame('Ada Jansen', $open['visits'][0]['assignments'][0]['employee']['name']);
        $this->assertArrayNotHasKey('email', $open['visits'][0]['assignments'][0]['employee']);
        $this->assertArrayNotHasKey('phone', $open['visits'][0]['assignments'][0]['employee']);
        $this->assertSame($repair->id, $open['visits'][1]['assignments'][0]['employee']['id']);
        $this->assertSame([], $open['visits'][2]['assignments']);
        $this->assertNotNull($open['visits'][0]['planned_start']);
        $this->assertNotNull($open['visits'][0]['actual_start']);
        $this->assertNotSame($open['visits'][0]['planned_start'], $open['visits'][0]['actual_start']);
        $this->assertSame('Diagnose op locatie', $open['visits'][0]['notes']);
        $this->assertSame('Diagnose afgerond.', $open['visits'][0]['completion_notes']);
        $this->assertSame($first, $open['findings'][0]['service_visit_id']);
        $this->assertSame($first, $open['visits'][0]['findings'][0]['service_visit_id']);
        $this->assertSame([], $open['visits'][1]['findings']);
        $this->assertSame($second, $open['tasks'][0]['service_visit_id']);
        $this->assertNull($open['tasks'][0]['completed_by_name']);
        $this->assertSame($second, $open['materials'][0]['service_visit_id']);
        $this->assertSame('1.00', $open['materials'][0]['planned_quantity']);
        $this->assertSame('1.00', $open['materials'][0]['used_quantity']);
        $this->assertNull($open['materials'][1]['service_visit_id']);
        $this->assertArrayNotHasKey('price', $open['materials'][0]);
        $this->assertSame('rapport.pdf', $open['attachments'][0]['name']);
        $this->assertArrayNotHasKey('url', $open['attachments'][0]);

        $closed = $this->postJson('/api/v1/work-orders/'.$order['id'].'/status', [
            'status' => 'completed',
            'resolution' => 'Pomp hersteld na vervolgbezoek.',
        ])->assertSuccessful()->json('data');
        $this->assertSame('completed', $closed['status']);
        $this->assertSame('Pomp hersteld na vervolgbezoek.', $closed['resolution']);
        $this->assertNotNull($closed['completed_at']);
        $this->assertSame('scheduled', $closed['visits'][2]['status']);
        $this->assertSame('Diagnose afgerond.', $closed['visits'][0]['completion_notes']);
        $this->assertSame($order['number'], $closed['number']);

        Customer::query()->whereKey($customer['id'])->update(['name' => 'Nieuwe naam']);
        ServiceSite::query()->whereKey($site['id'])->update(['name' => 'Nieuwe locatie', 'city' => 'Delft']);
        $snapshot = $this->getJson('/api/v1/work-orders/'.$order['id'])->assertSuccessful()->json('data');
        $this->assertSame('Rapport', $snapshot['customer_name']);
        $this->assertSame('Rotterdam', $snapshot['site_name']);
        $this->assertSame('Rotterdam', $snapshot['site_city']);

        $events = collect($this->getJson('/api/v1/work-orders/'.$order['id'].'/activity')->assertSuccessful()->json('data'))
            ->pluck('event');
        $this->assertTrue($events->contains('visit_completed'));
        $this->assertTrue($events->contains('completed'));
        $this->assertSame(1, $events->filter(fn (string $event): bool => $event === 'completed')->count());

        $cancelled = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Geannuleerd rapport',
        ]))->assertSuccessful()->json('data');
        $this->postJson('/api/v1/work-orders/'.$cancelled['id'].'/status', ['status' => 'cancelled'])->assertSuccessful();
        $cancelledReport = $this->getJson('/api/v1/work-orders/'.$cancelled['id'])->assertSuccessful()->json('data');
        $this->assertSame('cancelled', $cancelledReport['status']);
        $this->assertNull($cancelledReport['resolution']);
        $this->assertNull($cancelledReport['completed_at']);
        $this->assertSame([], $cancelledReport['visits']);
    }

    public function test_a_service_report_uses_the_existing_work_order_permission(): void
    {
        Storage::fake('local');
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Inzage');
        $site = $this->site($customer['id'], 'Leiden');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Rapportrechten',
        ]))->assertSuccessful()->json('data.id');
        $mediaId = $this->postJson('/api/v1/work-orders/'.$orderId.'/attachments', [
            'file' => UploadedFile::fake()->create('rapport.pdf', 12, 'application/pdf'),
        ])->assertSuccessful()->json('data.attachments.0.id');

        $this->actingAsWith(['view work_orders']);
        $this->getJson('/api/v1/work-orders/'.$orderId)
            ->assertSuccessful()
            ->assertJsonPath('data.title', 'Rapportrechten');
        $this->get('/api/v1/work-orders/'.$orderId.'/attachments/'.$mediaId)->assertSuccessful();

        $this->actingAsColleague();
        $this->getJson('/api/v1/work-orders/'.$orderId)->assertForbidden();
        $this->get('/api/v1/work-orders/'.$orderId.'/attachments/'.$mediaId)->assertForbidden();
        $this->assertSame(1, WorkOrder::query()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function customer(string $name): array
    {
        return $this->postJson('/api/v1/customers', [
            'name' => $name,
            'reference' => 'WF06-'.$name,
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
            'street' => 'Havenweg 15',
            'postal_code' => '3011AA',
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
