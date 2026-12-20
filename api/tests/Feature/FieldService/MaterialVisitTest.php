<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MaterialVisitTest extends TestCase
{
    use RefreshDatabase;

    public function test_materials_keep_the_visit_they_were_recorded_against(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Materiaal');
        $site = $this->site($customer['id'], 'Rotterdam');
        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Twee bezoeken met materialen',
        ]))->assertSuccessful()->json('data');
        $other = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Andere opdracht',
        ]))->assertSuccessful()->json('data');

        $first = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-21 08:00:00',
            'planned_end' => '2026-12-21 12:00:00',
        ])->assertSuccessful()->json('data.visits.0.id');
        $second = $this->postJson('/api/v1/work-orders/'.$order['id'].'/visits', [
            'planned_start' => '2026-12-22 09:00:00',
            'planned_end' => '2026-12-22 13:00:00',
        ])->assertSuccessful()->json('data.visits.1.id');
        $foreignVisit = $this->postJson('/api/v1/work-orders/'.$other['id'].'/visits', [
            'planned_start' => '2026-12-23 08:00:00',
            'planned_end' => '2026-12-23 10:00:00',
        ])->assertSuccessful()->json('data.visits.0.id');

        $general = $this->postJson('/api/v1/work-orders/'.$order['id'].'/materials', [
            'name' => 'Poetslappen',
            'unit' => 'stuks',
            'planned_quantity' => 2,
            'used_quantity' => 1,
        ])->assertSuccessful()->json('data.materials.0');
        $this->assertNull($general['service_visit_id']);
        $this->assertSame('2.00', $general['planned_quantity']);
        $this->assertSame('1.00', $general['used_quantity']);

        $visitOneMaterial = $this->postJson('/api/v1/work-orders/'.$order['id'].'/materials', [
            'name' => 'Diagnosepakking',
            'unit' => 'stuks',
            'planned_quantity' => 1,
            'used_quantity' => 1,
            'service_visit_id' => $first,
        ])->assertSuccessful()->json('data');
        $this->assertSame($first, collect($visitOneMaterial['materials'])->firstWhere('name', 'Diagnosepakking')['service_visit_id']);

        $visitTwoMaterial = $this->postJson('/api/v1/work-orders/'.$order['id'].'/materials', [
            'name' => 'Pompafdichting',
            'unit' => 'stuks',
            'planned_quantity' => 1,
            'used_quantity' => 0,
            'service_visit_id' => $second,
        ])->assertSuccessful()->json('data');
        $seal = collect($visitTwoMaterial['materials'])->firstWhere('name', 'Pompafdichting');
        $this->assertSame($second, $seal['service_visit_id']);
        $this->assertSame('1.00', $seal['planned_quantity']);
        $this->assertSame('0.00', $seal['used_quantity']);

        $this->putJson('/api/v1/work-orders/'.$order['id'].'/materials/'.$seal['id'], [
            'used_quantity' => 1,
        ])->assertSuccessful();
        $updated = collect($this->getJson('/api/v1/work-orders/'.$order['id'])->json('data.materials'))
            ->firstWhere('name', 'Pompafdichting');
        $this->assertSame($second, $updated['service_visit_id']);
        $this->assertSame('1.00', $updated['used_quantity']);

        $this->postJson('/api/v1/work-orders/'.$order['id'].'/materials', [
            'name' => 'Verkeerd bezoek',
            'unit' => 'stuks',
            'planned_quantity' => 1,
            'service_visit_id' => $foreignVisit,
        ])->assertUnprocessable()->assertJsonValidationErrors(['service_visit_id']);
        $this->putJson('/api/v1/work-orders/'.$order['id'].'/materials/'.$general['id'], [
            'service_visit_id' => $foreignVisit,
        ])->assertUnprocessable()->assertJsonValidationErrors(['service_visit_id']);
        $this->assertSame(3, WorkOrderMaterial::query()->where('work_order_id', $order['id'])->count());
        $this->assertNull(WorkOrderMaterial::query()->findOrFail($general['id'])->service_visit_id);

        $report = $this->getJson('/api/v1/work-orders/'.$order['id'])->assertSuccessful()->json('data');
        $materials = collect($report['materials']);
        $this->assertSame($first, $materials->firstWhere('name', 'Diagnosepakking')['service_visit_id']);
        $this->assertSame($second, $materials->firstWhere('name', 'Pompafdichting')['service_visit_id']);
        $this->assertNull($materials->firstWhere('name', 'Poetslappen')['service_visit_id']);
        $this->assertSame('1.00', $materials->firstWhere('name', 'Poetslappen')['used_quantity']);
        $this->assertArrayNotHasKey('price', $materials->firstWhere('name', 'Pompafdichting'));
        $this->assertSame($order['number'], $report['number']);
    }

    public function test_material_mutations_require_the_existing_material_permission(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Rechten');
        $site = $this->site($customer['id'], 'Leiden');
        $orderId = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data.id');
        $visitId = $this->postJson('/api/v1/work-orders/'.$orderId.'/visits', [
            'planned_start' => '2026-12-21 08:00:00',
            'planned_end' => '2026-12-21 12:00:00',
        ])->assertSuccessful()->json('data.visits.0.id');

        $this->actingAsWith(['view work_orders']);
        $this->postJson('/api/v1/work-orders/'.$orderId.'/materials', [
            'name' => 'Onbevoegd',
            'unit' => 'stuks',
            'planned_quantity' => 1,
            'service_visit_id' => $visitId,
        ])->assertForbidden();
        $this->assertSame(0, WorkOrderMaterial::query()->count());

        $this->actingAsWith(['manage work order materials']);
        $created = $this->postJson('/api/v1/work-orders/'.$orderId.'/materials', [
            'name' => 'Bevoegd materiaal',
            'unit' => 'stuks',
            'planned_quantity' => 1,
            'used_quantity' => 0,
            'service_visit_id' => $visitId,
        ])->assertSuccessful()->json('data.materials.0');
        $this->assertSame($visitId, $created['service_visit_id']);

        $this->actingAsWith(['view work_orders']);
        $this->putJson('/api/v1/work-orders/'.$orderId.'/materials/'.$created['id'], [
            'used_quantity' => 1,
        ])->assertForbidden();
        $this->assertSame('0.00', WorkOrderMaterial::query()->findOrFail($created['id'])->used_quantity);

        $this->actingAsWith(['manage work order materials']);
        $this->putJson('/api/v1/work-orders/'.$orderId.'/materials/'.$created['id'], [
            'used_quantity' => 1,
        ])->assertSuccessful()->assertJsonPath('data.materials.0.used_quantity', '1.00');
        $this->assertSame($visitId, WorkOrderMaterial::query()->findOrFail($created['id'])->service_visit_id);
        $this->assertSame(1, WorkOrder::query()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function customer(string $name): array
    {
        return $this->postJson('/api/v1/customers', [
            'name' => $name,
            'reference' => 'FS13-'.$name,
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
