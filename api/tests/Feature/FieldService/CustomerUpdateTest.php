<?php

namespace Tests\Feature\FieldService;

use Domain\Auth\Models\User;
use Domain\FieldService\Enums\CustomerPortalAccessLevel;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\CustomerMembership;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceRequestCustomerUpdate;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CustomerUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_updates_stay_on_the_request_and_out_of_other_customers(): void
    {
        [$customer, $site] = $this->place('West');
        [$otherCustomer, $otherSite] = $this->place('Noord');
        $reporter = $this->portalUser($customer, CustomerPortalAccessLevel::Reporter, [$site->id]);
        $manager = $this->portalUser($customer, CustomerPortalAccessLevel::CustomerManager);
        $outsider = $this->portalUser($otherCustomer, CustomerPortalAccessLevel::CustomerManager);
        $publisher = $this->internalUser(['view service_requests', 'publish service request updates', 'update service_requests', 'link service request work orders', 'create work_orders']);
        $reader = $this->internalUser(['view service_requests']);

        $this->actingAs($reporter);
        $created = $this->postJson('/api/v1/portal/service-requests', [
            'title' => 'Verlichting uit',
            'description' => 'De halverlichting blijft uit.',
            'service_site_id' => $site->id,
            'internal_notes' => 'Dit mag de klant niet zien.',
        ])->assertCreated()->json('data');
        $this->assertSame([], $created['customer_updates']);
        $this->assertArrayNotHasKey('internal_notes', $created);
        ServiceRequest::query()->whereKey($created['id'])->update([
            'internal_notes' => 'Alleen intern zichtbaar.',
        ]);

        $this->actingAs($reader);
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/customer-updates', [
            'message' => 'Uw melding is in behandeling genomen.',
        ])->assertForbidden();

        $this->actingAs($reporter);
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/customer-updates', [
            'message' => 'Uw melding is in behandeling genomen.',
        ])->assertForbidden();
        $this->getJson('/api/v1/work-orders')->assertForbidden();

        $this->actingAs($publisher);
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/customer-updates', [
            'message' => '   ',
        ])->assertUnprocessable()->assertJsonValidationErrors(['message']);

        $statusBefore = ServiceRequest::query()->findOrFail($created['id'])->status->value;
        $first = $this->postJson('/api/v1/service-requests/'.$created['id'].'/customer-updates', [
            'message' => 'Uw melding is in behandeling genomen.',
        ])->assertSuccessful()->json('data');
        $this->postJson('/api/v1/service-requests/'.$created['id'].'/customer-updates', [
            'message' => 'Uw melding is in behandeling genomen.',
        ])->assertSuccessful();
        $this->assertSame(1, ServiceRequestCustomerUpdate::query()->count());
        $this->assertSame($statusBefore, ServiceRequest::query()->findOrFail($created['id'])->status->value);
        $this->assertSame('Uw melding is in behandeling genomen.', $first['customer_updates'][0]['message']);
        $this->assertSame($publisher->name, $first['customer_updates'][0]['author_name']);
        $this->assertArrayNotHasKey('email', $first['customer_updates'][0]);

        $linked = $this->postJson('/api/v1/service-requests/'.$created['id'].'/work-orders', [
            'title' => 'Verlichting herstellen',
            'customer_id' => $customer->id,
            'service_site_id' => $site->id,
            'type' => 'repair',
            'priority' => 'normal',
            'source' => 'internal',
        ])->assertSuccessful()->json('data');
        $this->assertSame('new', $linked['status']);
        $workOrderId = $linked['work_orders'][0]['id'];
        $this->assertSame('draft', WorkOrder::query()->findOrFail($workOrderId)->status->value);

        $second = $this->postJson('/api/v1/service-requests/'.$created['id'].'/customer-updates', [
            'message' => 'Er is een bezoek gepland.',
        ])->assertSuccessful()->json('data');
        $this->assertSame([
            'Uw melding is in behandeling genomen.',
            'Er is een bezoek gepland.',
        ], collect($second['customer_updates'])->pluck('message')->all());
        $this->assertSame('new', $second['status']);
        $this->assertSame('draft', WorkOrder::query()->findOrFail($workOrderId)->status->value);

        $this->actingAs($reporter);
        $this->getJson('/api/v1/work-orders/'.$workOrderId)->assertForbidden();
        $this->getJson('/api/v1/work-orders/'.$workOrderId.'/attachments/1')->assertForbidden();

        $colleague = $this->portalUser($customer, CustomerPortalAccessLevel::Reporter, [$site->id]);
        $this->actingAs($colleague);
        $this->getJson('/api/v1/portal/service-requests/'.$created['id'])->assertNotFound();

        $this->actingAs($manager);
        $visible = $this->getJson('/api/v1/portal/service-requests/'.$created['id'])->assertSuccessful()->json('data');
        $this->assertSame('Er is een bezoek gepland.', $visible['customer_updates'][1]['message']);
        $this->assertArrayNotHasKey('author_name', $visible['customer_updates'][0]);
        $this->assertArrayNotHasKey('internal_notes', $visible);
        $this->assertArrayNotHasKey('work_orders', $visible);

        $this->actingAs($reporter);
        $this->getJson('/api/v1/portal/service-requests/'.$created['id'])
            ->assertSuccessful()
            ->assertJsonCount(2, 'data.customer_updates');

        $foreign = ServiceRequest::factory()->create([
            'customer_id' => $otherCustomer->id,
            'service_site_id' => $otherSite->id,
            'internal_notes' => 'Alleen intern.',
        ]);
        ServiceRequestCustomerUpdate::query()->create([
            'service_request_id' => $foreign->id,
            'message' => 'Update voor een andere klant.',
            'created_by' => $publisher->id,
        ]);

        $this->getJson('/api/v1/portal/service-requests/'.$foreign->id)->assertNotFound();
        $this->actingAs($outsider);
        $this->getJson('/api/v1/portal/service-requests/'.$created['id'])->assertNotFound();
        $this->assertSame(1, ServiceRequest::query()->whereKey($created['id'])->count());
    }

    /**
     * @return array{0: Customer, 1: ServiceSite}
     */
    private function place(string $name): array
    {
        $customer = Customer::factory()->create(['name' => $name, 'is_active' => true]);
        $site = ServiceSite::factory()->create([
            'customer_id' => $customer->id,
            'name' => $name.' gebouw',
            'is_active' => true,
        ]);

        return [$customer, $site];
    }

    /**
     * @param  list<int>  $siteIds
     */
    private function portalUser(Customer $customer, CustomerPortalAccessLevel $level, array $siteIds = []): User
    {
        $user = User::factory()->create(['employee_id' => null]);
        $user->givePermissionTo(Permission::findOrCreate('access customer portal', 'web'));
        $membership = CustomerMembership::query()->create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'access_level' => $level,
        ]);
        $membership->syncAuthorizedSites($siteIds);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function internalUser(array $permissions): User
    {
        $user = User::factory()->create();
        $permissions[] = 'access field service';
        foreach (array_unique($permissions) as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }
}
