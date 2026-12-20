<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\FieldService\Enums\CustomerPortalAccessLevel;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\CustomerMembership;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_users_are_scoped_and_cannot_use_internal_apis(): void
    {
        [$customer, $westpoort, $rijnpark] = $this->customerWithSites('Rivierenstad');
        [$otherCustomer, $otherSite] = $this->customerWithSites('Noordzee');

        $manager = $this->portalUser($customer, CustomerPortalAccessLevel::CustomerManager);
        $reporter = $this->portalUser($customer, CustomerPortalAccessLevel::Reporter, [$westpoort->id]);
        $stranger = User::factory()->create();
        $colleague = User::factory()->create();

        $this->actingAs($colleague);
        $this->getJson('/api/v1/portal/me')->assertForbidden();

        $this->actingAs($stranger);
        $this->givePortalPermission($stranger);
        $this->getJson('/api/v1/portal/me')->assertForbidden();

        $this->actingAs($manager);
        $this->getJson('/api/v1/portal/me')
            ->assertSuccessful()
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonPath('data.customer.email', $customer->email)
            ->assertJsonPath('data.customer.phone', $customer->phone)
            ->assertJsonPath('data.access_level', 'customer_manager')
            ->assertJsonCount(2, 'data.service_sites')
            ->assertJsonMissingPath('data.customer.internal_notes');

        $this->getJson('/api/v1/portal/service-sites')
            ->assertSuccessful()
            ->assertJsonCount(2, 'data');

        $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Ventilatie werkt niet',
            'description' => 'De luchtbehandeling op Westpoort blaast geen lucht.',
            'service_site_id' => $westpoort->id,
            'customer_id' => $otherCustomer->id,
            'created_by' => $colleague->id,
            'reporter_name' => 'Noor van Dijk',
            'reporter_email' => 'noor@example.test',
        ])->assertUnprocessable()->assertJsonValidationErrors(['customer_id', 'created_by']);

        $managerRequest = $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Ventilatie werkt niet',
            'description' => 'De luchtbehandeling op Westpoort blaast geen lucht.',
            'service_site_id' => $westpoort->id,
            'reporter_name' => 'Noor van Dijk',
            'reporter_email' => 'noor@example.test',
        ])->assertCreated()->json('data');

        $this->assertMatchesRegularExpression('/^SR-\d{4}-\d{6}$/', $managerRequest['reference']);
        $this->assertSame('new', $managerRequest['status']);
        $this->assertSame('fault', $managerRequest['request_type']);
        $this->assertSame($customer->id, $managerRequest['customer']['id']);
        $this->assertArrayNotHasKey('internal_notes', $managerRequest);
        $this->assertArrayNotHasKey('work_orders', $managerRequest);
        $this->assertArrayNotHasKey('resolution', $managerRequest);
        $this->assertArrayNotHasKey('created_by', $managerRequest);

        $stored = ServiceRequest::query()->findOrFail($managerRequest['id']);
        $this->assertSame($customer->id, $stored->customer_id);
        $this->assertSame($manager->id, $stored->created_by);
        $this->assertSame('portal', $stored->channel->value);

        $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Storing Rijnpark',
            'description' => 'De lift blijft steken.',
            'service_site_id' => $rijnpark->id,
        ])->assertCreated();

        $this->actingAs($reporter);
        $this->getJson('/api/v1/portal/service-sites')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $westpoort->id);

        $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Niet toegestaan gebouw',
            'description' => 'Deze locatie hoort niet bij de melder.',
            'service_site_id' => $rijnpark->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['service_site_id']);

        $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Andere klant',
            'description' => 'Deze locatie hoort bij een andere klant.',
            'service_site_id' => $otherSite->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['service_site_id']);

        $reporterRequest = $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Lamp defect',
            'description' => 'De verlichting in de hal blijft uit.',
            'service_site_id' => $westpoort->id,
        ])->assertCreated()->json('data');

        $this->getJson('/api/v1/portal/service-requests')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $reporterRequest['id']);

        $this->getJson('/api/v1/portal/service-requests/'.$managerRequest['id'])->assertNotFound();
        $this->getJson('/api/v1/portal/service-requests/'.$reporterRequest['id'])
            ->assertSuccessful()
            ->assertJsonPath('data.reference', $reporterRequest['reference'])
            ->assertJsonMissingPath('data.internal_notes')
            ->assertJsonMissingPath('data.work_orders');

        $this->actingAs($manager);
        $this->getJson('/api/v1/portal/service-requests')
            ->assertSuccessful()
            ->assertJsonCount(3, 'data');
        $this->getJson('/api/v1/portal/service-requests?search=Ventilatie&status=new')
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', $managerRequest['id']);

        $foreign = ServiceRequest::factory()->create([
            'customer_id' => $otherCustomer->id,
            'service_site_id' => $otherSite->id,
            'created_by' => $colleague->id,
        ]);
        $this->getJson('/api/v1/portal/service-requests/'.$foreign->id)->assertNotFound();

        $this->getJson('/api/v1/service-requests')->assertForbidden();
        $this->getJson('/api/v1/service-requests/'.$managerRequest['id'])->assertForbidden();
        $this->postJson('/api/v1/service-requests', [])->assertForbidden();
        $this->getJson('/api/v1/work-orders')->assertForbidden();
        $this->postJson('/api/v1/work-orders', [])->assertForbidden();
        $this->getJson('/api/v1/customers')->assertForbidden();

        $this->actingAsSuperAdmin();
        $order = $this->postJson('/api/v1/work-orders', [
            'title' => 'Interne opdracht',
            'customer_id' => $customer->id,
            'service_site_id' => $westpoort->id,
            'type' => 'repair',
            'priority' => 'normal',
            'source' => 'internal',
        ])->assertSuccessful()->json('data');

        $this->actingAs($manager);
        $this->getJson('/api/v1/work-orders/'.$order['id'])->assertForbidden();
        $this->getJson('/api/v1/work-orders/'.$order['id'].'/attachments/1')->assertForbidden();
        $this->assertSame(1, WorkOrder::query()->count());
    }

    public function test_a_portal_request_enters_the_existing_internal_intake(): void
    {
        [$customer, $westpoort] = $this->customerWithSites('Westpoort');
        $manager = $this->portalUser($customer, CustomerPortalAccessLevel::CustomerManager);

        $this->actingAs($manager);
        $created = $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Ventilatie werkt niet',
            'description' => 'De luchtbehandeling blaast geen lucht.',
            'service_site_id' => $westpoort->id,
            'reporter_name' => 'Noor van Dijk',
            'reporter_email' => 'noor@example.test',
            'reporter_phone' => '0611111111',
            'request_type' => 'maintenance',
            'preferred_service_date' => now()->addDays(4)->toDateString(),
            'preferred_time_window' => 'morning',
        ])->assertCreated()->json('data');

        $this->assertSame('maintenance', $created['request_type']);
        $this->assertSame('morning', $created['preferred_time_window']);

        $this->actingAsSuperAdmin();
        $this->getJson('/api/v1/service-requests?search='.$created['reference'])
            ->assertSuccessful()
            ->assertJsonPath('data.0.reference', $created['reference'])
            ->assertJsonPath('data.0.channel', 'portal')
            ->assertJsonPath('data.0.reporter_name', 'Noor van Dijk')
            ->assertJsonPath('data.0.status', 'new')
            ->assertJsonPath('data.0.request_type', 'maintenance')
            ->assertJsonPath('data.0.preferred_time_window', 'morning')
            ->assertJsonPath('data.0.work_orders', []);

        $this->putJson('/api/v1/service-requests/'.$created['id'], [
            'title' => 'Ventilatie werkt niet',
            'description' => 'De luchtbehandeling blaast geen lucht.',
            'customer_id' => $customer->id,
            'service_site_id' => $westpoort->id,
            'reporter_name' => 'Noor van Dijk',
            'reporter_email' => 'noor@example.test',
            'reporter_phone' => '0611111111',
            'channel' => 'portal',
            'internal_notes' => 'Intake blijft intern.',
        ])->assertSuccessful()
            ->assertJsonPath('data.request_type', 'maintenance')
            ->assertJsonPath('data.preferred_time_window', 'morning')
            ->assertJsonPath('data.internal_notes', 'Intake blijft intern.');

        $this->postJson('/api/v1/service-requests/'.$created['id'].'/status', [
            'status' => 'in_review',
        ])->assertSuccessful()->assertJsonPath('data.status', 'in_review');

        $linked = $this->postJson('/api/v1/service-requests/'.$created['id'].'/work-orders', [
            'title' => 'Ventilatie herstellen',
            'description' => 'Controle van de luchtbehandeling.',
            'customer_id' => $customer->id,
            'service_site_id' => $westpoort->id,
            'type' => 'repair',
            'priority' => 'normal',
            'source' => 'internal',
        ])->assertSuccessful()->json('data');

        $this->assertSame('in_review', $linked['status']);
        $this->assertCount(1, $linked['work_orders']);
        $this->assertSame(1, ServiceRequest::query()->count());

        $urgentRequest = ServiceRequest::factory()->create([
            'customer_id' => $customer->id,
            'service_site_id' => $westpoort->id,
            'status' => 'in_review',
        ]);
        $urgent = $this->postJson('/api/v1/service-requests/'.$urgentRequest->id.'/work-orders', [
            'title' => 'Spoed ventilatie',
            'customer_id' => $customer->id,
            'service_site_id' => $westpoort->id,
            'type' => 'repair',
            'priority' => 'urgent',
            'source' => 'phone',
        ])->assertSuccessful()->json('data');
        $this->assertSame('urgent', $urgent['work_orders'][0]['priority']);
        $this->assertSame('in_review', $urgent['status']);

        $this->actingAs($manager);
        $portalView = $this->getJson('/api/v1/portal/service-requests/'.$created['id'])
            ->assertSuccessful()
            ->json('data');
        $this->assertSame('in_review', $portalView['status']);
        $this->assertArrayNotHasKey('work_orders', $portalView);
        $this->assertArrayNotHasKey('internal_notes', $portalView);
    }

    public function test_portal_summary_and_request_preferences_stay_scoped_and_validated(): void
    {
        [$customer, $westpoort, $rijnpark] = $this->customerWithSites('Rivierenstad');
        [$otherCustomer, $otherSite] = $this->customerWithSites('Noordzee');
        $manager = $this->portalUser($customer, CustomerPortalAccessLevel::CustomerManager);
        $reporter = $this->portalUser($customer, CustomerPortalAccessLevel::Reporter, [$westpoort->id]);
        $outsider = $this->portalUser($otherCustomer, CustomerPortalAccessLevel::CustomerManager);

        $this->actingAs($manager);
        $this->getJson('/api/v1/portal/summary')
            ->assertSuccessful()
            ->assertJsonPath('data.open_requests', 0)
            ->assertJsonPath('data.in_review_requests', 0)
            ->assertJsonPath('data.service_sites', 2)
            ->assertJsonPath('data.recent_requests', [])
            ->assertJsonPath('data.recent_updates', []);

        $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Ongeldig type',
            'description' => 'Dit type bestaat niet.',
            'service_site_id' => $westpoort->id,
            'request_type' => 'urgent',
        ])->assertUnprocessable()->assertJsonValidationErrors(['request_type']);

        $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Verleden datum',
            'description' => 'Een gewenste datum in het verleden is niet toegestaan.',
            'service_site_id' => $westpoort->id,
            'preferred_service_date' => now()->subDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['preferred_service_date']);

        $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Ongeldig dagdeel',
            'description' => 'Dit dagdeel bestaat niet.',
            'service_site_id' => $westpoort->id,
            'preferred_time_window' => 'night',
        ])->assertUnprocessable()->assertJsonValidationErrors(['preferred_time_window']);

        $preferredDate = now()->addDays(5)->toDateString();
        $created = $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Onderhoud klimaat',
            'description' => 'Graag de klimaatinstallatie nalopen.',
            'service_site_id' => $rijnpark->id,
            'request_type' => 'maintenance',
            'preferred_service_date' => $preferredDate,
            'preferred_time_window' => 'afternoon',
        ])->assertCreated()->json('data');

        $this->assertSame('maintenance', $created['request_type']);
        $this->assertSame($preferredDate, substr((string) $created['preferred_service_date'], 0, 10));
        $this->assertSame('afternoon', $created['preferred_time_window']);
        $this->assertArrayNotHasKey('internal_notes', $created);
        $this->assertSame(0, WorkOrder::query()->count());

        $stored = ServiceRequest::query()->findOrFail($created['id']);
        $this->assertSame('maintenance', $stored->request_type?->value);
        $this->assertSame($preferredDate, $stored->preferred_service_date?->toDateString());
        $this->assertSame('portal', $stored->channel->value);
        $this->assertSame('new', $stored->status->value);

        $this->actingAs($reporter);
        $this->getJson('/api/v1/portal/summary')
            ->assertSuccessful()
            ->assertJsonPath('data.open_requests', 0)
            ->assertJsonPath('data.service_sites', 1)
            ->assertJsonPath('data.recent_requests', []);
        $this->getJson('/api/v1/portal/service-requests/'.$created['id'])->assertNotFound();

        $this->actingAs($outsider);
        $this->getJson('/api/v1/portal/summary')
            ->assertSuccessful()
            ->assertJsonPath('data.open_requests', 0)
            ->assertJsonPath('data.service_sites', 2);
        $this->getJson('/api/v1/portal/service-requests/'.$created['id'])->assertNotFound();
        $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Andere klant',
            'description' => 'Deze locatie hoort bij een andere klant.',
            'service_site_id' => $otherSite->id,
            'request_type' => 'general',
        ])->assertCreated();

        $this->actingAs($manager);
        $this->getJson('/api/v1/portal/summary')
            ->assertSuccessful()
            ->assertJsonPath('data.open_requests', 1)
            ->assertJsonPath('data.recent_requests.0.id', $created['id'])
            ->assertJsonMissingPath('data.recent_requests.0.internal_notes');
    }

    public function test_reporter_sites_must_belong_to_the_membership_customer(): void
    {
        [$customer] = $this->customerWithSites('Eigen');
        [, $foreignSite] = $this->customerWithSites('Vreemd');
        $reporter = $this->portalUser($customer, CustomerPortalAccessLevel::Reporter);

        $this->expectException(ValidationException::class);
        $reporter->customerMembership->syncAuthorizedSites([$foreignSite->id]);
    }

    /**
     * @return array{0: Customer, 1: ServiceSite, 2?: ServiceSite}
     */
    private function customerWithSites(string $name): array
    {
        $customer = Customer::factory()->create([
            'name' => $name.' Vastgoed',
            'reference' => 'PORTAL-'.$name,
            'is_active' => true,
        ]);
        $first = ServiceSite::factory()->create([
            'customer_id' => $customer->id,
            'name' => $name === 'Rivierenstad' ? 'Kantoorgebouw Westpoort' : $name.' Noord',
            'is_active' => true,
        ]);
        $second = ServiceSite::factory()->create([
            'customer_id' => $customer->id,
            'name' => $name === 'Rivierenstad' ? 'Bedrijfsgebouw Rijnpark' : $name.' Zuid',
            'is_active' => true,
        ]);

        return [$customer, $first, $second];
    }

    /**
     * @param  list<int>  $siteIds
     */
    private function portalUser(Customer $customer, CustomerPortalAccessLevel $level, array $siteIds = []): User
    {
        $user = User::factory()->create(['employee_id' => null]);
        $this->givePortalPermission($user);
        $membership = CustomerMembership::query()->create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'access_level' => $level,
        ]);
        $membership->syncAuthorizedSites($siteIds);
        $user->setRelation('customerMembership', $membership);

        return $user;
    }

    private function givePortalPermission(User $user): void
    {
        $user->givePermissionTo(Permission::findOrCreate('access customer portal', 'web'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
