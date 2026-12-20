<?php

namespace Database\Seeders;

use Domain\Auth\Enums\UserStatus;
use Domain\Auth\Models\Role;
use Domain\Auth\Models\User;
use Domain\FieldService\Enums\CustomerPortalAccessLevel;
use Domain\FieldService\Enums\ServiceRequestChannel;
use Domain\FieldService\Enums\ServiceRequestPreferredWindow;
use Domain\FieldService\Enums\ServiceRequestStatus;
use Domain\FieldService\Enums\ServiceRequestType;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\CustomerMembership;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Support\ServiceRequestNumber;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class CustomerPortalDemoSeeder extends Seeder
{
    public const PASSWORD = 'HanabDemo2026';

    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        [$managerRole, $reporterRole] = $this->roles();

        $rivierenstad = $this->customer('WF02-DEMO', 'Rivierenstad Vastgoed B.V.', 'info@rivierenstad.example.test', '0105550202');
        $westpoort = $this->site($rivierenstad, 'Kantoorgebouw Westpoort', 'Westpoort 12', '3045AB', 'Rotterdam', 'Meld je bij de receptie.');
        $rijnpark = $this->site($rivierenstad, 'Bedrijfsgebouw Rijnpark', 'Rijnpark 8', '2491AA', 'Den Haag', 'Meld je bij de receptie van Rijnpark.');

        $havenstad = $this->customer('DUMMY-HAVEN', 'Havenstad Beheer B.V.', 'info@havenstad.example.test', '0105551101');
        $maasvlakte = $this->site($havenstad, 'Magazijn Maasvlakte', 'Antarcticaweg 12', '3199KA', 'Rotterdam', 'Meld je bij de portier van het magazijn.');
        $this->site($havenstad, 'Kantoor Wilhelminakade', 'Wilhelminakade 101', '3072AP', 'Rotterdam', 'Receptie op de begane grond.');

        $manager = $this->account('klantbeheerder@rivierenstad.example.test', 'Noor van Dijk', $managerRole);
        $westpoortReporter = $this->account('melder.westpoort@rivierenstad.example.test', 'Lars Bakker', $reporterRole);
        $rijnparkReporter = $this->account('melder.rijnpark@rivierenstad.example.test', 'Mila Hendriks', $reporterRole);
        $havenManager = $this->account('klantbeheerder@havenstad.example.test', 'Peter de Graaf', $managerRole);
        $maasvlakteReporter = $this->account('melder.maasvlakte@havenstad.example.test', 'Sofie Vermeer', $reporterRole);

        $this->membership($manager, $rivierenstad, CustomerPortalAccessLevel::CustomerManager, []);
        $this->membership($westpoortReporter, $rivierenstad, CustomerPortalAccessLevel::Reporter, [$westpoort->id]);
        $this->membership($rijnparkReporter, $rivierenstad, CustomerPortalAccessLevel::Reporter, [$rijnpark->id]);
        $this->membership($havenManager, $havenstad, CustomerPortalAccessLevel::CustomerManager, []);
        $this->membership($maasvlakteReporter, $havenstad, CustomerPortalAccessLevel::Reporter, [$maasvlakte->id]);

        $this->request($westpoort, $westpoortReporter, 'Ventilatie Westpoort', [
            'description' => 'De luchtbehandeling op Westpoort blaast te weinig lucht.',
            'request_type' => ServiceRequestType::Fault,
            'preferred_service_date' => now()->addDays(3)->toDateString(),
            'preferred_time_window' => ServiceRequestPreferredWindow::Morning,
            'status' => ServiceRequestStatus::InReview,
            'update' => 'Uw melding is in behandeling genomen.',
        ]);
        $this->request($rijnpark, $rijnparkReporter, 'Toegangspoort Rijnpark hapert', [
            'description' => 'De toegangspoort bij de expeditie sluit niet meer volledig.',
            'request_type' => ServiceRequestType::Fault,
            'status' => ServiceRequestStatus::New,
        ]);
        $this->request($rijnpark, $manager, 'Onderhoud klimaat Rijnpark', [
            'description' => 'Graag het periodieke onderhoud van de klimaatinstallatie inplannen.',
            'request_type' => ServiceRequestType::Maintenance,
            'preferred_service_date' => now()->addDays(8)->toDateString(),
            'preferred_time_window' => ServiceRequestPreferredWindow::Afternoon,
            'status' => ServiceRequestStatus::New,
        ]);
        $this->request($maasvlakte, $maasvlakteReporter, 'Dockdeur Maasvlakte klemt', [
            'description' => 'Dockdeur 2 blijft halverwege hangen.',
            'request_type' => ServiceRequestType::Fault,
            'status' => ServiceRequestStatus::New,
        ]);
        $this->request($maasvlakte, $havenManager, 'Vraag over planning Maasvlakte', [
            'description' => 'Wanneer kunnen jullie de jaarlijkse inspectie van de roldeuren inplannen?',
            'request_type' => ServiceRequestType::General,
            'status' => ServiceRequestStatus::InReview,
            'update' => 'Uw vraag is in behandeling genomen.',
        ]);
    }

    /**
     * @return array{0: Role, 1: Role}
     */
    private function roles(): array
    {
        $guard = config('auth.defaults.guard');
        Permission::query()->firstOrCreate([
            'name' => 'access customer portal',
            'guard_name' => $guard,
        ]);

        $managerRole = Role::query()->firstOrCreate([
            'name' => 'portal-customer-manager',
            'guard_name' => $guard,
        ]);
        $reporterRole = Role::query()->firstOrCreate([
            'name' => 'portal-reporter',
            'guard_name' => $guard,
        ]);
        $managerRole->syncPermissions(['access customer portal']);
        $reporterRole->syncPermissions(['access customer portal']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return [$managerRole, $reporterRole];
    }

    private function customer(string $reference, string $name, string $email, string $phone): Customer
    {
        return Customer::query()->updateOrCreate(
            ['reference' => $reference],
            [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'is_active' => true,
            ],
        );
    }

    private function site(Customer $customer, string $name, string $street, string $postalCode, string $city, string $instructions): ServiceSite
    {
        return ServiceSite::query()->updateOrCreate(
            [
                'customer_id' => $customer->id,
                'name' => $name,
            ],
            [
                'street' => $street,
                'postal_code' => $postalCode,
                'city' => $city,
                'country' => 'NL',
                'instructions' => $instructions,
                'is_active' => true,
            ],
        );
    }

    private function account(string $email, string $name, Role $role): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->password = self::PASSWORD;
        $user->email_verified_at = now();
        $user->status = UserStatus::Active;
        $user->password_set_at = now();
        $user->employee_id = null;
        $user->is_internal_account = false;
        $user->save();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'onboarding_completed_at' => now(),
        ])->save();
        $user->syncRoles([$role]);
        $user->syncPermissions([]);

        return $user->fresh();
    }

    /**
     * @param  list<int>  $siteIds
     */
    private function membership(User $user, Customer $customer, CustomerPortalAccessLevel $level, array $siteIds): void
    {
        $membership = CustomerMembership::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'customer_id' => $customer->id,
                'access_level' => $level,
            ],
        );

        $membership->syncAuthorizedSites($siteIds);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function request(ServiceSite $site, User $reporter, string $title, array $attributes): void
    {
        $request = ServiceRequest::query()->firstOrNew([
            'customer_id' => $site->customer_id,
            'title' => $title,
        ]);

        if (! $request->exists) {
            $request->reference = ServiceRequestNumber::next();
            $request->received_at = now()->subDay();
            $request->channel = ServiceRequestChannel::Portal;
        }

        $request->fill([
            'description' => $attributes['description'],
            'service_site_id' => $site->id,
            'reporter_name' => $reporter->name,
            'reporter_email' => $reporter->email,
            'request_type' => $attributes['request_type'],
            'preferred_service_date' => $attributes['preferred_service_date'] ?? null,
            'preferred_time_window' => $attributes['preferred_time_window'] ?? null,
            'status' => $attributes['status'],
            'created_by' => $reporter->id,
        ]);
        $request->save();

        if (! empty($attributes['update']) && $request->customerUpdates()->doesntExist()) {
            $request->customerUpdates()->create([
                'message' => $attributes['update'],
                'created_by' => null,
            ]);
        }
    }
}
