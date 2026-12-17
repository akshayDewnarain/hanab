<?php

namespace Tests\Feature\Insights;

use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\Insights\Intelligence\LanguageModel;
use Domain\Insights\Models\DashboardAiTrace;
use Domain\Insights\Models\DashboardRun;
use Domain\Insights\Models\DashboardRunDailyStat;
use Domain\Insights\Models\SavedDashboard;
use Domain\Insights\Planning\DashboardPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ScriptedLanguageModel;
use Tests\TestCase;

class InsightQualityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsSuperAdmin();
    }

    public function test_supported_questions_keep_a_valid_plan_or_a_clear_unsupported_outcome(): void
    {
        [$role, $utrecht] = $this->place('Utrecht');
        $rotterdam = EmployeeLocation::factory()->create(['name' => 'Rotterdam', 'is_active' => true]);
        $this->employee($role, $utrecht, 'Ada', 'Jansen', true);
        $this->employee($role, $rotterdam, 'Bram', 'Bakker', true);
        $this->employee($role, $utrecht, 'Chris', 'Cornelisse', false);

        $locations = $this->postJson('/api/v1/insights/ask', [
            'question' => 'Vergelijk het aantal medewerkers tussen verschillende locaties.',
        ])->assertOk();
        $locations->assertJsonPath('data.status', 'ok');
        $locations->assertJsonPath('data.query.operation', 'aggregate');
        $locations->assertJsonPath('data.query.groupBy', 'location');
        $locations->assertJsonPath('data.query.measure', 'employees');
        $this->assertTrue($locations->json('data.query.filters.0.value'));
        $labels = collect($locations->json('data.datasets.by_location.rows'))->pluck('value', 'label');
        $this->assertSame(1, $labels['Utrecht']);
        $this->assertSame(1, $labels['Rotterdam']);

        $active = $this->postJson('/api/v1/insights/ask', [
            'question' => 'Hoeveel actieve medewerkers zijn er per locatie?',
        ])->assertOk();
        $active->assertJsonPath('data.status', 'ok');
        $active->assertJsonPath('data.query.operation', 'aggregate');
        $active->assertJsonPath('data.query.groupBy', 'location');
        $this->assertTrue(collect($active->json('data.query.filters'))->contains(fn ($filter): bool => ($filter['field'] ?? null) === 'is_active' && ($filter['value'] ?? null) === true));

        $overview = $this->postJson('/api/v1/insights/ask', [
            'question' => "Geef mij een overzicht van alle collega's.",
        ])->assertOk();
        $overview->assertJsonPath('data.status', 'ok');
        $overview->assertJsonPath('data.query.operation', 'search');

        $skills = $this->postJson('/api/v1/insights/ask', [
            'question' => 'Welke vaardigheden komen het meeste voor?',
        ])->assertOk();
        $skills->assertJsonPath('data.status', 'unavailable');
        $skills->assertJsonPath('data.code', 'DATA_UNAVAILABLE');
        $skills->assertJsonPath('data.layout', null);

        $certificates = $this->postJson('/api/v1/insights/ask', [
            'question' => 'Toon de verdeling van certificaten per categorie.',
        ])->assertOk();
        $certificates->assertJsonPath('data.status', 'unavailable');
        $certificates->assertJsonPath('data.code', 'DATA_UNAVAILABLE');
        $certificates->assertJsonPath('data.layout', null);
    }

    public function test_a_location_comparison_with_model_wording_becomes_a_valid_plan(): void
    {
        [$role, $utrecht] = $this->place('Utrecht');
        $rotterdam = EmployeeLocation::factory()->create(['name' => 'Rotterdam', 'is_active' => true]);
        $this->employee($role, $utrecht, 'Ada', 'Jansen', true);
        $this->employee($role, $rotterdam, 'Bram', 'Bakker', true);

        $model = new ScriptedLanguageModel([json_encode([
            'queries' => [
                'people' => [
                    'operation' => 'count',
                    'groupBy' => 'locaties',
                ],
            ],
            'components' => [[
                'type' => 'chart',
                'title' => 'Locaties',
                'query' => 'people',
                'dataset' => 'locations',
            ]],
        ], JSON_THROW_ON_ERROR)]);
        $response = $this->ask('Vergelijk het aantal medewerkers tussen verschillende locaties.', $model);

        $response->assertJsonPath('data.status', 'ok');
        $response->assertJsonPath('data.plan.queries.people.operation', 'aggregate');
        $response->assertJsonPath('data.plan.queries.people.groupBy', 'location');
        $response->assertJsonPath('data.plan.queries.people.measure', 'employees');
        $response->assertJsonPath('data.layout.components.0.type', 'bar');
        $response->assertJsonPath('data.meta.repairAttempted', false);
        $this->assertCount(1, $model->requests);
        $run = DashboardRun::query()->firstOrFail();
        $this->assertSame(DashboardPlanner::TEMPLATE_VERSION, $run->prompt_template_version);
        $this->assertFalse($run->repair_attempted);
        $labels = collect($response->json('data.datasets.people.by_location.rows'))->pluck('value', 'label');
        $this->assertSame(1, $labels['Utrecht']);
        $this->assertSame(1, $labels['Rotterdam']);
    }

    public function test_one_repair_can_correct_a_schema_error_and_a_second_failure_stops(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $this->employee($role, $location, 'Ada', 'Jansen', true);
        $invalid = json_encode([
            'title' => 'Cirkel',
            'queries' => ['people' => [
                'schemaVersion' => 1,
                'resource' => 'employee',
                'operation' => 'count',
                'filters' => [['field' => 'is_active', 'operator' => 'equals', 'value' => true]],
                'fields' => ['first_name'],
                'sort' => [],
                'pagination' => ['page' => 1, 'perPage' => 25],
                'groupBy' => null,
                'measure' => 'employees',
            ]],
            'components' => [[
                'id' => 'chart',
                'type' => 'line',
                'title' => 'Cirkel',
                'query' => 'people',
                'dataset' => 'summary',
                'span' => 6,
            ]],
        ], JSON_THROW_ON_ERROR);
        $valid = json_encode([
            'title' => 'Aantal',
            'queries' => ['people' => [
                'schemaVersion' => 1,
                'resource' => 'employee',
                'operation' => 'count',
                'filters' => [['field' => 'is_active', 'operator' => 'equals', 'value' => true]],
                'fields' => ['first_name'],
                'sort' => [],
                'pagination' => ['page' => 1, 'perPage' => 25],
                'groupBy' => null,
                'measure' => 'employees',
            ]],
            'components' => [[
                'id' => 'total',
                'type' => 'kpi',
                'title' => 'Medewerkers',
                'query' => 'people',
                'dataset' => 'summary',
                'span' => 4,
            ]],
        ], JSON_THROW_ON_ERROR);

        $repaired = new ScriptedLanguageModel([$invalid, $valid]);
        $ok = $this->ask('Toon het aantal medewerkers.', $repaired);
        $ok->assertJsonPath('data.status', 'ok');
        $ok->assertJsonPath('data.meta.repairAttempted', true);
        $ok->assertJsonPath('data.meta.repairSucceeded', true);
        $this->assertIsInt($ok->json('data.meta.repairDurationMs'));
        $this->assertCount(2, $repaired->requests);
        $run = DashboardRun::query()->latest('created_at')->firstOrFail();
        $this->assertTrue($run->repair_attempted);
        $this->assertTrue($run->repair_succeeded);
        $this->assertNotSame([], $run->validation_errors);

        $failed = new ScriptedLanguageModel([$invalid, $invalid]);
        $rejected = $this->ask('Toon het aantal medewerkers.', $failed);
        $rejected->assertJsonPath('data.status', 'invalid');
        $rejected->assertJsonPath('data.code', 'PLAN_INVALID');
        $rejected->assertJsonPath('data.layout', null);
        $rejected->assertJsonPath('data.meta.repairAttempted', true);
        $rejected->assertJsonPath('data.meta.repairSucceeded', false);
        $this->assertCount(2, $failed->requests);

        config(['insights.plan_repair' => false]);
        $once = new ScriptedLanguageModel([$invalid, $valid]);
        $stopped = $this->ask('Toon het aantal medewerkers.', $once);
        $stopped->assertJsonPath('data.status', 'invalid');
        $stopped->assertJsonPath('data.meta.repairAttempted', false);
        $this->assertCount(1, $once->requests);
    }

    public function test_a_repaired_plan_is_still_rejected_when_it_uses_a_hidden_field(): void
    {
        $hidden = json_encode([
            'title' => 'Verborgen',
            'queries' => ['people' => [
                'schemaVersion' => 1,
                'resource' => 'employee',
                'operation' => 'search',
                'filters' => [[
                    'field' => 'date_of_birth',
                    'operator' => 'equals',
                    'value' => '1990-01-01',
                ]],
                'fields' => ['first_name'],
                'sort' => [],
                'pagination' => ['page' => 1, 'perPage' => 25],
                'groupBy' => null,
                'measure' => 'employees',
            ]],
            'components' => [[
                'id' => 'rows',
                'type' => 'table',
                'title' => 'Mensen',
                'query' => 'people',
                'dataset' => 'employees',
                'span' => 12,
            ]],
        ], JSON_THROW_ON_ERROR);
        $model = new ScriptedLanguageModel([$hidden, $hidden]);

        $response = $this->ask('Toon geboortedata.', $model);

        $response->assertJsonPath('data.status', 'invalid');
        $response->assertJsonPath('data.datasets', []);
        $this->assertCount(2, $model->requests);
        $this->assertStringNotContainsString('date_of_birth', json_encode($model->requests[0]['registry']));
    }

    public function test_a_direct_plan_with_group_by_on_a_count_is_still_rejected(): void
    {
        $this->postJson('/api/v1/insights/query', [
            'plan' => [
                'title' => 'Locaties',
                'queries' => ['people' => [
                    'schemaVersion' => 1,
                    'resource' => 'employee',
                    'operation' => 'count',
                    'filters' => [['field' => 'is_active', 'operator' => 'equals', 'value' => true]],
                    'fields' => ['first_name'],
                    'sort' => [],
                    'pagination' => ['page' => 1, 'perPage' => 25],
                    'groupBy' => 'location',
                    'measure' => 'employees',
                ]],
                'components' => [[
                    'id' => 'locations',
                    'type' => 'bar',
                    'title' => 'Per locatie',
                    'query' => 'people',
                    'dataset' => 'by_location',
                    'span' => 12,
                ]],
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'PLAN_INVALID');
    }

    public function test_a_chart_follow_up_preserves_the_location_analysis(): void
    {
        [$role, $utrecht] = $this->place('Utrecht');
        $rotterdam = EmployeeLocation::factory()->create(['name' => 'Rotterdam', 'is_active' => true]);
        $this->employee($role, $utrecht, 'Ada', 'Jansen', true);
        $this->employee($role, $rotterdam, 'Bram', 'Bakker', true);

        $asked = $this->postJson('/api/v1/insights/ask', [
            'question' => 'Toon medewerkers per locatie.',
        ])->assertOk();
        $asked->assertJsonPath('data.query.groupBy', 'location');

        $followed = $this->postJson('/api/v1/insights/follow-up', [
            'question' => 'Maak er een staafdiagram van.',
            'query' => $asked->json('data.query'),
            'parentRunId' => $asked->json('data.run.id'),
            'sessionId' => $asked->json('data.run.sessionId'),
        ])->assertOk();
        $followed->assertJsonPath('data.status', 'ok');
        $followed->assertJsonPath('data.query.operation', 'aggregate');
        $followed->assertJsonPath('data.query.groupBy', 'location');
        $followed->assertJsonPath('data.query.measure', 'employees');
        $this->assertSame(['kpi', 'bar'], collect($followed->json('data.layout.components'))->pluck('type')->all());

        $detail = $this->getJson('/api/v1/insights/diagnostics/runs/'.$followed->json('data.run.id'))->assertOk();
        $types = array_column($detail->json('data.changes'), 'type');
        $this->assertContains('visualization_removed', $types);
        $this->assertNotContains('grouping_changed', $types);
        $this->assertNotContains('metric_changed', $types);
        $detail->assertJsonPath('data.repair.attempted', false);
    }

    public function test_old_prompt_history_can_be_pruned_without_deleting_a_saved_dashboard(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $this->employee($role, $location, 'Ada', 'Jansen', true);
        $asked = $this->postJson('/api/v1/insights/ask', [
            'question' => 'Vergelijk het aantal medewerkers tussen verschillende locaties.',
        ])->assertOk();
        $parentId = $asked->json('data.run.id');
        $this->postJson('/api/v1/insights/saved', [
            'runId' => $parentId,
            'title' => 'Locaties',
        ])->assertCreated();
        $followed = $this->postJson('/api/v1/insights/follow-up', [
            'question' => 'Maak er een staafdiagram van.',
            'query' => $asked->json('data.query'),
            'parentRunId' => $parentId,
            'sessionId' => $asked->json('data.run.sessionId'),
        ])->assertOk();
        DashboardAiTrace::query()->create([
            'dashboard_run_id' => $parentId,
            'model' => 'gpt-test',
            'request_payload' => ['question' => 'bewaard'],
            'response_payload' => ['status' => 'ok'],
            'token_usage' => ['total_tokens' => 3],
            'duration_ms' => 10,
            'expires_at' => now()->addDays(14),
        ]);
        $parent = DashboardRun::query()->findOrFail($parentId);
        $parent->created_at = now()->subDays(120);
        $parent->save();

        config(['insights.history_retention_days' => 0]);
        $this->artisan('insights:prune-history')->assertSuccessful();
        $this->assertNotNull(DashboardRun::query()->find($parentId));

        config(['insights.history_retention_days' => 90]);
        $this->artisan('insights:prune-history')->assertSuccessful();

        $this->assertNull(DashboardRun::query()->find($parentId));
        $this->assertSame(0, DashboardAiTrace::query()->count());
        $saved = SavedDashboard::query()->firstOrFail();
        $this->assertNull($saved->dashboard_run_id);
        $this->assertSame('query', $saved->definition_kind);
        $this->assertSame('aggregate', $saved->definition['operation']);
        $child = DashboardRun::query()->findOrFail($followed->json('data.run.id'));
        $this->assertNull($child->parent_run_id);
        $this->assertSame(1, (int) DashboardRunDailyStat::query()->sum('total'));
        $this->assertStringNotContainsString('Vergelijk', (string) json_encode(DashboardRunDailyStat::query()->first()?->toArray()));

        $this->postJson('/api/v1/insights/saved/'.$saved->id.'/open')
            ->assertOk()
            ->assertJsonPath('data.status', 'ok');

        $this->artisan('insights:prune-history')->assertSuccessful();
        $this->assertSame(1, (int) DashboardRunDailyStat::query()->sum('total'));
    }

    private function ask(string $question, ScriptedLanguageModel $model)
    {
        config(['insights.model.enabled' => true]);
        $this->app->instance(LanguageModel::class, $model);

        return $this->postJson('/api/v1/insights/ask', ['question' => $question])->assertOk();
    }

    /**
     * @return array{0: EmployeeRole, 1: EmployeeLocation}
     */
    private function place(string $location): array
    {
        return [
            EmployeeRole::factory()->create(['name' => 'Monteur', 'is_active' => true]),
            EmployeeLocation::factory()->create(['name' => $location, 'is_active' => true]),
        ];
    }

    private function employee(
        EmployeeRole $role,
        EmployeeLocation $location,
        string $firstName,
        string $lastName,
        bool $active,
    ): Employee {
        return Employee::factory()->create([
            'employee_role_id' => $role->id,
            'employee_location_id' => $location->id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => strtolower($firstName).'.'.strtolower($lastName).'.'.uniqid().'@example.com',
            'is_active' => $active,
        ]);
    }
}
