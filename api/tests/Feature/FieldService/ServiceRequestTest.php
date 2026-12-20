<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_colleagues_cannot_manage_service_requests(): void
    {
        $this->getJson('/api/v1/service-requests')->assertUnauthorized();

        $this->actingAsSuperAdmin();
        $customer = $this->customer('Poort');
        $created = $this->postJson('/api/v1/service-requests', $this->payload($customer['id']))
            ->assertSuccessful()
            ->json('data');

        $this->actingAsColleague();
        $this->getJson('/api/v1/service-requests')->assertForbidden();
        $this->postJson('/api/v1/service-requests', [])->assertForbidden();
        $this->getJson('/api/v1/service-requests/'.$created['id'])->assertForbidden();
        $this->putJson('/api/v1/service-requests/'.$created['id'], [])->assertForbidden();
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/status', ['status' => 'handled'])->assertForbidden();
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/work-orders', ['work_order_id' => 1])->assertForbidden();
    }

    public function test_a_request_can_be_registered_listed_and_kept_on_its_customer(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Noord');
        $other = $this->customer('Zuid');
        $site = $this->site($customer['id'], 'Utrecht');
        $foreign = $this->site($other['id'], 'Rotterdam');

        $this->postJson('/api/v1/service-requests', $this->payload($customer['id'], [
            'service_site_id' => $foreign['id'],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['service_site_id']);

        $created = $this->postJson('/api/v1/service-requests', $this->payload($customer['id'], [
            'service_site_id' => $site['id'],
            'title' => 'Ventilatie werkt niet',
            'reporter_name' => 'Sam Vos',
            'reporter_email' => 'sam@example.test',
            'reporter_phone' => '0612345678',
            'channel' => 'phone',
        ]))->assertSuccessful()->json('data');

        $this->assertMatchesRegularExpression('/^SR-\d{4}-\d{6}$/', $created['reference']);
        $this->assertSame('new', $created['status']);
        $this->assertSame('Sam Vos', $created['reporter_name']);
        $this->assertSame('sam@example.test', $created['reporter_email']);
        $this->assertSame('0612345678', $created['reporter_phone']);
        $this->assertSame($site['id'], $created['service_site_id']);
        $this->assertSame([], $created['work_orders']);

        $withoutSite = $this->postJson('/api/v1/service-requests', $this->payload($customer['id'], [
            'title' => 'Locatie nog onduidelijk',
        ]))->assertSuccessful()->json('data');
        $this->assertNull($withoutSite['service_site_id']);

        $this->getJson('/api/v1/service-requests?filter[status]=new&filter[customer_id]='.$customer['id'].'&filter[channel]=phone&search=Ventilatie')
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', $created['id']);

        $this->getJson('/api/v1/service-requests?search='.$created['reference'])
            ->assertSuccessful()
            ->assertJsonPath('data.0.reference', $created['reference']);

        $this->putJson('/api/v1/service-requests/'.$created['id'], $this->payload($customer['id'], [
            'service_site_id' => $site['id'],
            'title' => 'Ventilatie werkt niet',
            'internal_notes' => 'Gebeld door de receptie.',
        ]))->assertSuccessful()->assertJsonPath('data.internal_notes', 'Gebeld door de receptie.');

        $events = collect($this->getJson('/api/v1/service-requests/'.$created['id'].'/activity')->assertSuccessful()->json('data'));
        $this->assertTrue($events->contains(fn (array $event): bool => $event['event'] === 'registered'));
        $this->assertTrue($events->contains(fn (array $event): bool => $event['event'] === 'updated'));
    }

    public function test_a_request_can_be_resolved_without_a_work_order(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Klimaat');
        $created = $this->postJson('/api/v1/service-requests', $this->payload($customer['id'], [
            'title' => 'Vraag over instellingen',
        ]))->assertSuccessful()->json('data');

        $this->postJson('/api/v1/service-requests/'.$created['id'].'/status', ['status' => 'handled'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['resolution']);

        $handled = $this->postJson('/api/v1/service-requests/'.$created['id'].'/status', [
            'status' => 'in_review',
        ])->assertSuccessful()->json('data');
        $this->assertSame('in_review', $handled['status']);

        $closed = $this->postJson('/api/v1/service-requests/'.$created['id'].'/status', [
            'status' => 'handled',
            'resolution' => 'De vraag is telefonisch beantwoord.',
        ])->assertSuccessful()->json('data');

        $this->assertSame('handled', $closed['status']);
        $this->assertSame('De vraag is telefonisch beantwoord.', $closed['resolution']);
        $this->assertSame([], $closed['work_orders']);
        $this->assertSame([], $closed['allowed_transitions']);
        $this->assertSame(0, WorkOrder::query()->count());

        $this->putJson('/api/v1/service-requests/'.$created['id'], $this->payload($customer['id'], [
            'title' => 'Achteraf wijzigen',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['service_request']);

        $this->deleteJson('/api/v1/service-requests/'.$created['id'])->assertUnprocessable();
        $this->assertNotNull(ServiceRequest::query()->find($created['id']));

        $events = collect($this->getJson('/api/v1/service-requests/'.$created['id'].'/activity')->json('data'));
        $this->assertTrue($events->contains(fn (array $event): bool => $event['event'] === 'reviewed'));
        $this->assertTrue($events->contains(fn (array $event): bool => $event['event'] === 'resolved'));
    }

    public function test_linking_a_work_order_keeps_both_records_independent(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Haven');
        $other = $this->customer('Kade');
        $site = $this->site($customer['id'], 'Amsterdam');
        $foreign = $this->site($other['id'], 'Leiden');

        $request = $this->postJson('/api/v1/service-requests', $this->payload($customer['id'], [
            'service_site_id' => $site['id'],
            'title' => 'Storing pomp',
        ]))->assertSuccessful()->json('data');

        $direct = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Directe werkopdracht',
        ]))->assertSuccessful()->json('data');
        $this->assertMatchesRegularExpression('/^WO-\d{4}-\d{6}$/', $direct['number']);
        $this->assertSame(0, ServiceRequest::query()->findOrFail($request['id'])->workOrders()->count());

        $linkedOrder = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Storing pomp',
        ]))->assertSuccessful()->json('data');

        $linked = $this->postJson('/api/v1/service-requests/'.$request['id'].'/work-orders', [
            'work_order_id' => $linkedOrder['id'],
        ])->assertSuccessful()->json('data');
        $this->assertSame('new', $linked['status']);
        $this->assertSame($linkedOrder['number'], $linked['work_orders'][0]['number']);
        $this->assertSame('Storing pomp', $linked['title']);

        $this->postJson('/api/v1/service-requests/'.$request['id'].'/work-orders', [
            'work_order_id' => $linkedOrder['id'],
        ])->assertSuccessful();
        $this->assertSame(1, ServiceRequest::query()->findOrFail($request['id'])->workOrders()->count());
        $this->assertSame(1, Activity::query()->where('subject_id', $request['id'])->where('event', 'work_order_linked')->count());

        $this->putJson('/api/v1/work-orders/'.$linkedOrder['id'], $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Storing pomp bijgewerkt',
        ]))->assertSuccessful();
        $this->assertSame('Storing pomp', $this->getJson('/api/v1/service-requests/'.$request['id'])->json('data.title'));

        $foreignOrder = $this->postJson('/api/v1/work-orders', $this->orderPayload($other['id'], $foreign['id']))
            ->assertSuccessful()
            ->json('data');
        $this->postJson('/api/v1/service-requests/'.$request['id'].'/work-orders', [
            'work_order_id' => $foreignOrder['id'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['work_order_id']);
        $this->assertSame(1, ServiceRequest::query()->findOrFail($request['id'])->workOrders()->count());
        $this->assertSame('new', ServiceRequest::query()->findOrFail($request['id'])->status->value);
        $this->assertNotNull(WorkOrder::query()->find($foreignOrder['id']));

        $this->putJson('/api/v1/service-requests/'.$request['id'], $this->payload($other['id'], [
            'service_site_id' => $foreign['id'],
            'title' => 'Storing pomp',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['customer_id']);

        $this->assertNotSame($request['reference'], $direct['number']);
        $this->assertSame(1, (int) substr($request['reference'], -6));
        $this->assertSame(1, (int) substr($direct['number'], -6));
    }

    public function test_creating_a_work_order_from_a_service_request_is_atomic(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Delta');
        $other = $this->customer('Eems');
        $site = $this->site($customer['id'], 'Rotterdam');
        $foreign = $this->site($other['id'], 'Delfzijl');
        $request = $this->postJson('/api/v1/service-requests', $this->payload($customer['id'], [
            'service_site_id' => $site['id'],
            'title' => 'Storing pomp',
        ]))->assertSuccessful()->json('data');

        $before = WorkOrder::query()->count();
        $this->postJson('/api/v1/service-requests/'.$request['id'].'/work-orders', $this->orderPayload($other['id'], $foreign['id'], [
            'title' => 'Verkeerde klant',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['work_order_id']);
        $this->assertSame($before, WorkOrder::query()->count());
        $this->assertSame(0, ServiceRequest::query()->findOrFail($request['id'])->workOrders()->count());
        $this->assertSame('new', ServiceRequest::query()->findOrFail($request['id'])->status->value);

        $created = $this->postJson('/api/v1/service-requests/'.$request['id'].'/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Storing pomp',
            'priority' => 'normal',
            'source' => 'phone',
        ]))->assertSuccessful()->json('data');
        $this->assertSame('new', $created['status']);
        $this->assertMatchesRegularExpression('/^WO-\d{4}-\d{6}$/', $created['work_orders'][0]['number']);
        $this->assertSame('normal', $created['work_orders'][0]['priority']);
        $orderId = $created['work_orders'][0]['id'];
        $order = $this->getJson('/api/v1/work-orders/'.$orderId)->assertSuccessful()->json('data');
        $this->assertSame('draft', $order['status']);
        $this->assertSame('phone', $order['source']);
        $this->assertSame($request['id'], $order['service_requests'][0]['id']);
        $this->assertSame([], $order['visits']);

        $urgentRequest = $this->postJson('/api/v1/service-requests', $this->payload($customer['id'], [
            'service_site_id' => $site['id'],
            'title' => 'Spoedstoring',
        ]))->assertSuccessful()->json('data');
        $urgent = $this->postJson('/api/v1/service-requests/'.$urgentRequest['id'].'/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Spoedstoring',
            'priority' => 'urgent',
            'source' => 'phone',
        ]))->assertSuccessful()->json('data');
        $this->assertSame('urgent', $urgent['work_orders'][0]['priority']);

        $direct = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id'], [
            'title' => 'Losse werkopdracht',
        ]))->assertSuccessful()->json('data');
        $this->assertSame([], $direct['service_requests'] ?? []);

        $this->actingAsWith(['link service request work orders', 'view service_requests']);
        $this->postJson('/api/v1/service-requests/'.$request['id'].'/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertForbidden();
        $this->actingAsWith(['create work_orders', 'view service_requests']);
        $this->postJson('/api/v1/service-requests/'.$request['id'].'/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertForbidden();
    }

    public function test_permissions_split_intake_resolution_and_linking(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Beheer');
        $site = $this->site($customer['id'], 'Delft');
        $order = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data');

        $reader = $this->actingAsWith(['view service_requests']);
        $this->getJson('/api/v1/service-requests')->assertSuccessful();
        $this->postJson('/api/v1/service-requests', $this->payload($customer['id']))->assertForbidden();

        $editor = $this->actingAsWith(['view service_requests', 'create service_requests', 'update service_requests']);
        $created = $this->postJson('/api/v1/service-requests', $this->payload($customer['id'], [
            'service_site_id' => $site['id'],
        ]))->assertSuccessful()->json('data');
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/status', ['status' => 'in_review'])->assertSuccessful();
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/status', [
            'status' => 'handled',
            'resolution' => 'Klaar',
        ])->assertForbidden();
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/work-orders', [
            'work_order_id' => $order['id'],
        ])->assertForbidden();

        $this->actingAsWith(['view service_requests', 'resolve service requests']);
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/status', [
            'status' => 'handled',
            'resolution' => 'Telefonisch opgelost.',
        ])->assertSuccessful()->assertJsonPath('data.status', 'handled');

        $this->actingAs($editor);
        $second = $this->postJson('/api/v1/service-requests', $this->payload($customer['id'], [
            'service_site_id' => $site['id'],
            'title' => 'Tweede melding',
        ]))->assertSuccessful()->json('data');

        $this->actingAsWith(['link service request work orders', 'create work_orders', 'view work_orders']);
        $fresh = $this->postJson('/api/v1/work-orders', $this->orderPayload($customer['id'], $site['id']))
            ->assertSuccessful()
            ->json('data');
        $this->postJson('/api/v1/service-requests/'.$second['id'].'/work-orders', [
            'work_order_id' => $fresh['id'],
        ])->assertSuccessful()->assertJsonPath('data.status', 'new');
        $this->assertNotNull($reader->id);
    }

    public function test_a_new_request_can_be_deleted_and_a_customer_in_use_cannot(): void
    {
        $this->actingAsSuperAdmin();
        $customer = $this->customer('Tijdelijk');
        $created = $this->postJson('/api/v1/service-requests', $this->payload($customer['id']))
            ->assertSuccessful()
            ->json('data');

        $this->deleteJson('/api/v1/customers/'.$customer['id'])->assertStatus(409);
        $this->deleteJson('/api/v1/service-requests/'.$created['id'])->assertSuccessful();
        $this->assertNull(ServiceRequest::query()->find($created['id']));
        $this->deleteJson('/api/v1/customers/'.$customer['id'])->assertSuccessful();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(int $customerId, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Storingsmelding',
            'description' => 'De installatie reageert niet.',
            'customer_id' => $customerId,
            'reporter_name' => 'Alex Bakker',
            'reporter_email' => 'alex@example.test',
            'reporter_phone' => '0101112233',
            'channel' => 'phone',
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
            'reference' => 'SR-'.$name,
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
