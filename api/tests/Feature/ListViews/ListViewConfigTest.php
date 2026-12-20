<?php

namespace Tests\Feature\ListViews;

use Domain\Auth\Models\User;
use Domain\ListViews\Enums\ListViewConfigScope;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Support\ListViewConfigSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ListViewConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_list_view_configs(): void
    {
        $this->getJson('/api/v1/list-view-configs?entity=customers')->assertUnauthorized();
        $this->postJson('/api/v1/list-view-configs', [])->assertUnauthorized();
    }

    public function test_a_personal_configuration_is_stored_and_listed_for_its_owner(): void
    {
        $user = $this->actingAsCustomerViewer();
        $payload = $this->payload();

        $created = $this->postJson('/api/v1/list-view-configs', $payload)
            ->assertCreated()
            ->assertJsonPath('data.entity', 'customers')
            ->assertJsonPath('data.name', 'Open customers')
            ->assertJsonPath('data.scope', 'personal')
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.is_default', false)
            ->assertJsonPath('data.configuration.perPage', 25)
            ->assertJsonPath('data.configuration.columns.1.width', 180)
            ->json('data');

        $this->assertDatabaseHas('list_view_configs', [
            'id' => $created['id'],
            'entity' => 'customers',
            'scope' => ListViewConfigScope::Personal->value,
            'user_id' => $user->id,
            'created_by' => $user->id,
        ]);

        $this->getJson('/api/v1/list-view-configs?entity=customers')
            ->assertOk()
            ->assertJsonPath('data.0.id', $created['id']);

        $this->getJson('/api/v1/list-view-configs/'.$created['id'])
            ->assertOk()
            ->assertJsonPath('data.configuration.sort', 'name');

        $this->patchJson('/api/v1/list-view-configs/'.$created['id'], [
            'name' => 'Active customers',
            'configuration' => $this->configuration(['sort' => '-name', 'perPage' => 50]),
        ])->assertOk()
            ->assertJsonPath('data.name', 'Active customers')
            ->assertJsonPath('data.configuration.perPage', 50);

        $this->deleteJson('/api/v1/list-view-configs/'.$created['id'])->assertOk();
        $this->assertDatabaseMissing('list_view_configs', ['id' => $created['id']]);
    }

    public function test_invalid_payloads_entities_widths_page_sizes_and_duplicate_columns_are_rejected(): void
    {
        $this->actingAsCustomerViewer();

        $this->postJson('/api/v1/list-view-configs', $this->payload(['entity' => 'invoices']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['entity']);

        $this->postJson('/api/v1/list-view-configs', $this->payload([
            'configuration' => $this->configuration(['version' => 99]),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['configuration.version']);

        $this->postJson('/api/v1/list-view-configs', $this->payload([
            'configuration' => $this->configuration([
                'columns' => [
                    ['name' => 'name', 'visible' => true, 'width' => 12, 'quickFilter' => true],
                ],
            ]),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['configuration.columns.0.width']);

        $this->postJson('/api/v1/list-view-configs', $this->payload([
            'configuration' => $this->configuration(['perPage' => 15]),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['configuration.perPage']);

        $this->postJson('/api/v1/list-view-configs', $this->payload([
            'configuration' => $this->configuration([
                'columns' => [
                    ['name' => 'name', 'visible' => true, 'width' => null, 'quickFilter' => true],
                    ['name' => 'name', 'visible' => true, 'width' => null, 'quickFilter' => false],
                ],
            ]),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['configuration.columns.1.name']);

        $this->postJson('/api/v1/list-view-configs', $this->payload([
            'configuration' => $this->configuration([
                'columns' => [
                    ['name' => 'name', 'visible' => true, 'width' => null, 'quickFilter' => true, 'label' => 'Customer'],
                ],
            ]),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['configuration.columns.0']);
    }

    public function test_users_cannot_read_or_change_another_users_personal_configuration(): void
    {
        $owner = $this->actingAsCustomerViewer();
        $config = ListViewConfig::factory()->personal($owner)->create();

        $this->actingAsCustomerViewer();

        $this->getJson('/api/v1/list-view-configs?entity=customers')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/list-view-configs/'.$config->id)->assertNotFound();
        $this->patchJson('/api/v1/list-view-configs/'.$config->id, ['name' => 'Stolen'])->assertNotFound();
        $this->deleteJson('/api/v1/list-view-configs/'.$config->id)->assertNotFound();
    }

    public function test_employees_can_read_global_configurations_but_cannot_overwrite_them(): void
    {
        $admin = $this->actingAsSuperAdmin();
        $global = ListViewConfig::factory()->global()->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAsCustomerViewer();

        $this->getJson('/api/v1/list-view-configs?entity=customers')
            ->assertOk()
            ->assertJsonPath('data.0.id', $global->id)
            ->assertJsonPath('data.0.scope', 'global');

        $this->postJson('/api/v1/list-view-configs', $this->payload(['scope' => 'global']))
            ->assertForbidden();
        $this->patchJson('/api/v1/list-view-configs/'.$global->id, ['name' => 'Hacked'])
            ->assertForbidden();
        $this->deleteJson('/api/v1/list-view-configs/'.$global->id)
            ->assertForbidden();
        $this->putJson('/api/v1/list-view-configs/'.$global->id.'/default')
            ->assertForbidden();
    }

    public function test_administrators_can_manage_global_configurations_and_only_one_default_exists(): void
    {
        $this->actingAsSuperAdmin();

        $first = $this->postJson('/api/v1/list-view-configs', $this->payload([
            'name' => 'Default customers',
            'scope' => 'global',
            'is_default' => true,
        ]))->assertCreated()
            ->assertJsonPath('data.scope', 'global')
            ->assertJsonPath('data.user_id', null)
            ->assertJsonPath('data.is_default', true)
            ->json('data');

        $second = $this->postJson('/api/v1/list-view-configs', $this->payload([
            'name' => 'Compact customers',
            'scope' => 'global',
        ]))->assertCreated()->json('data');

        $this->putJson('/api/v1/list-view-configs/'.$second['id'].'/default')
            ->assertOk()
            ->assertJsonPath('data.is_default', true);

        $this->assertFalse(ListViewConfig::query()->findOrFail($first['id'])->is_default);
        $this->assertSame(1, ListViewConfig::query()->where('entity', 'customers')->where('is_default', true)->count());
        $this->assertSame('customers', ListViewConfig::query()->findOrFail($second['id'])->default_for_entity);

        $this->putJson('/api/v1/list-view-configs/'.$first['id'].'/default')->assertOk();
        $this->assertSame(1, ListViewConfig::query()->where('default_for_entity', 'customers')->count());
    }

    public function test_a_configuration_can_be_duplicated_as_a_personal_view(): void
    {
        $this->actingAsSuperAdmin();
        $global = ListViewConfig::factory()->global()->create(['name' => 'Shared customers']);

        $user = $this->actingAsCustomerViewer();
        $copy = $this->postJson('/api/v1/list-view-configs/'.$global->id.'/duplicate')
            ->assertCreated()
            ->assertJsonPath('data.scope', 'personal')
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.name', 'Shared customers')
            ->assertJsonPath('data.is_default', false)
            ->json('data');

        $this->assertNotSame($global->id, $copy['id']);
        $this->assertSame($global->configuration, ListViewConfig::query()->findOrFail($copy['id'])->configuration);
    }

    public function test_entity_access_is_required_and_scope_cannot_be_changed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->getJson('/api/v1/list-view-configs?entity=customers')->assertForbidden();
        $this->postJson('/api/v1/list-view-configs', $this->payload())->assertForbidden();

        $owner = $this->actingAsCustomerViewer();
        $config = ListViewConfig::factory()->personal($owner)->create();

        $this->patchJson('/api/v1/list-view-configs/'.$config->id, [
            'scope' => 'global',
            'user_id' => null,
            'entity' => 'work-orders',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['scope', 'user_id', 'entity']);
    }

    public function test_administrators_can_update_list_view_settings_and_employees_cannot(): void
    {
        $this->actingAsCustomerViewer();
        $this->getJson('/api/v1/list-view-settings')
            ->assertOk()
            ->assertJsonPath('data.employees_can_create_listviews', true)
            ->assertJsonPath('data.can_manage_global', false);

        $this->putJson('/api/v1/list-view-settings', [
            'employees_can_create_listviews' => false,
            'employees_can_edit_listviews' => true,
            'employees_can_delete_listviews' => true,
            'employees_can_duplicate_listviews' => true,
            'employees_can_customize_columns' => true,
            'employees_can_resize_columns' => true,
            'employees_can_set_default_listview' => true,
            'employees_max_personal_listviews_per_entity' => 2,
        ])->assertForbidden();

        $this->actingAsSuperAdmin();
        $this->putJson('/api/v1/list-view-settings', [
            'employees_can_create_listviews' => false,
            'employees_can_edit_listviews' => true,
            'employees_can_delete_listviews' => true,
            'employees_can_duplicate_listviews' => true,
            'employees_can_customize_columns' => true,
            'employees_can_resize_columns' => true,
            'employees_can_set_default_listview' => true,
            'employees_max_personal_listviews_per_entity' => 2,
        ])->assertOk()
            ->assertJsonPath('data.employees_can_create_listviews', false)
            ->assertJsonPath('data.employees_max_personal_listviews_per_entity', 2);

        $this->actingAsCustomerViewer();
        $this->postJson('/api/v1/list-view-configs', $this->payload())->assertForbidden();

        $this->getJson('/api/v1/list-view-configs?scope=global')->assertForbidden();

        $this->actingAsSuperAdmin();
        $this->getJson('/api/v1/list-view-configs?scope=global')->assertOk();
    }

    public function test_unsupported_filter_keys_are_rejected(): void
    {
        $this->actingAsCustomerViewer();

        $this->postJson('/api/v1/list-view-configs', $this->payload([
            'configuration' => $this->configuration([
                'filters' => ['secret_column' => 'nope'],
            ]),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['configuration.filters.secret_column']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace([
            'entity' => 'customers',
            'name' => 'Open customers',
            'description' => 'Customers that are still active.',
            'scope' => 'personal',
            'configuration' => $this->configuration(),
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function configuration(array $overrides = []): array
    {
        return array_replace([
            'version' => ListViewConfigSchema::VERSION,
            'columns' => [
                ['name' => 'name', 'visible' => true, 'width' => null, 'quickFilter' => true],
                ['name' => 'reference', 'visible' => true, 'width' => 180, 'quickFilter' => false],
            ],
            'quickFilterOrder' => ['name'],
            'filters' => ['is_active' => true],
            'sort' => 'name',
            'perPage' => 25,
        ], $overrides);
    }

    private function actingAsCustomerViewer(): User
    {
        $user = User::factory()->create();
        foreach (['access field service', 'view customers'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($user);

        return $user;
    }
}
