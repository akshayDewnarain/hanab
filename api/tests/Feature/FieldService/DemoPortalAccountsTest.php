<?php

namespace Tests\Feature\FieldService;

use Database\Seeders\CustomerPortalDemoSeeder;
use Database\Seeders\PermissionSeeder;
use Domain\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoPortalAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_portal_accounts_can_sign_in_and_stay_customer_scoped(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(CustomerPortalDemoSeeder::class);

        $manager = User::query()->where('email', 'klantbeheerder@rivierenstad.example.test')->firstOrFail();
        $westpoort = User::query()->where('email', 'melder.westpoort@rivierenstad.example.test')->firstOrFail();
        $rijnpark = User::query()->where('email', 'melder.rijnpark@rivierenstad.example.test')->firstOrFail();
        $haven = User::query()->where('email', 'klantbeheerder@havenstad.example.test')->firstOrFail();

        foreach ([$manager, $westpoort, $rijnpark, $haven] as $user) {
            $this->assertTrue(Hash::check(CustomerPortalDemoSeeder::PASSWORD, $user->password));
            $this->assertTrue($user->hasCompletedSecurity());
            $this->assertTrue($user->hasPortalAccess());
            $this->assertFalse($user->hasInternalWorkspace());
        }

        $this->actingAs($manager);
        $this->getJson('/api/v1/portal/me')
            ->assertSuccessful()
            ->assertJsonPath('data.access_level', 'customer_manager')
            ->assertJsonCount(2, 'data.service_sites');
        $this->getJson('/api/v1/service-requests')->assertForbidden();

        $this->actingAs($westpoort);
        $this->getJson('/api/v1/portal/service-sites')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kantoorgebouw Westpoort');
        $westpoortRequests = $this->getJson('/api/v1/portal/service-requests')->assertSuccessful()->json('data');
        $this->assertNotEmpty($westpoortRequests);
        $this->assertTrue(collect($westpoortRequests)->every(fn (array $request): bool => $request['service_site']['name'] === 'Kantoorgebouw Westpoort'));

        $this->actingAs($rijnpark);
        $this->getJson('/api/v1/portal/service-sites')
            ->assertSuccessful()
            ->assertJsonPath('data.0.name', 'Bedrijfsgebouw Rijnpark');
        $this->getJson('/api/v1/portal/service-requests/'.$westpoortRequests[0]['id'])->assertNotFound();

        $this->actingAs($haven);
        $havenSites = $this->getJson('/api/v1/portal/service-sites')->assertSuccessful()->json('data');
        $this->assertNotEmpty($havenSites);
        $this->assertFalse(collect($havenSites)->contains(fn (array $site): bool => $site['name'] === 'Kantoorgebouw Westpoort'));
        $this->getJson('/api/v1/portal/service-requests/'.$westpoortRequests[0]['id'])->assertNotFound();
    }
}
