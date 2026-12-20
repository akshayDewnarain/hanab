<?php

namespace Tests\Feature\Auth;

use Domain\Auth\Models\User;
use Domain\FieldService\Enums\CustomerPortalAccessLevel;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\CustomerMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PortalTwoFactorBypassTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_accounts_can_sign_in_without_a_code_on_a_demo_host(): void
    {
        config(['auth.portal_two_factor_bypass' => true, 'auth.local_two_factor_bypass' => false]);
        $portal = $this->portalUser();

        $signedIn = $this->postJson('http://hanab-demo.example.test/api/login', [
            'email' => $portal->email,
            'password' => 'password',
        ])->assertOk();

        $signedIn->assertJsonPath('data.step', 'authenticated');
        $this->assertIsString($signedIn->json('data.token'));

        $this->refreshAuth();
        $this->getJson('/api/user', $this->bearer($signedIn->json('data.token')))->assertOk();
        $this->getJson('/api/v1/portal/me', $this->bearer($signedIn->json('data.token')))->assertOk();
    }

    public function test_portal_accounts_without_completed_security_can_use_the_demo_bypass(): void
    {
        config(['auth.portal_two_factor_bypass' => true, 'auth.local_two_factor_bypass' => false]);
        $portal = $this->portalUser(withoutTwoFactor: true);

        $signedIn = $this->postJson('http://hanab-demo.example.test/api/login', [
            'email' => $portal->email,
            'password' => 'password',
        ])->assertOk();

        $signedIn->assertJsonPath('data.step', 'authenticated');
        $this->refreshAuth();
        $this->getJson('/api/v1/portal/me', $this->bearer($signedIn->json('data.token')))->assertOk();
    }

    public function test_internal_accounts_still_need_an_authenticator_when_the_portal_bypass_is_on(): void
    {
        config(['auth.portal_two_factor_bypass' => true, 'auth.local_two_factor_bypass' => false]);
        $internal = User::factory()->create();

        $this->postJson('http://hanab-demo.example.test/api/login', [
            'email' => $internal->email,
            'password' => 'password',
        ])->assertOk()->assertJsonPath('data.step', 'challenge');
    }

    public function test_portal_bypass_stays_off_when_disabled_or_in_production(): void
    {
        $portal = $this->portalUser();

        config(['auth.portal_two_factor_bypass' => false, 'auth.local_two_factor_bypass' => false]);
        $this->postJson('http://hanab-demo.example.test/api/login', [
            'email' => $portal->email,
            'password' => 'password',
        ])->assertOk()->assertJsonPath('data.step', 'challenge');

        config(['auth.portal_two_factor_bypass' => true]);
        $this->app['env'] = 'production';
        $this->postJson('http://hanab-demo.example.test/api/login', [
            'email' => $portal->email,
            'password' => 'password',
        ])->assertOk()->assertJsonPath('data.step', 'challenge');
    }

    private function portalUser(bool $withoutTwoFactor = false): User
    {
        $customer = Customer::factory()->create(['is_active' => true]);
        $factory = $withoutTwoFactor ? User::factory()->withoutTwoFactor() : User::factory();
        $user = $factory->create(['employee_id' => null]);
        $user->givePermissionTo(Permission::findOrCreate('access customer portal', 'web'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        CustomerMembership::query()->create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'access_level' => CustomerPortalAccessLevel::CustomerManager,
        ]);

        return $user;
    }

    private function refreshAuth(): void
    {
        $this->app['auth']->forgetGuards();
    }

    /**
     * @return array<string, string>
     */
    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }
}
