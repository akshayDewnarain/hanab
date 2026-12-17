<?php

namespace Tests\Feature\Insights;

use Domain\Employees\Models\Certificate;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\Employees\Models\Skill;
use Domain\Insights\Intelligence\LanguageModel;
use Domain\Insights\Models\InsightState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\Support\ScriptedLanguageModel;
use Tests\TestCase;

class DashboardPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsSuperAdmin();
    }

    public function test_a_plan_can_render_one_kpi_one_table_or_one_bar(): void
    {
        [$role, $utrecht] = $this->place('Utrecht');
        $rotterdam = EmployeeLocation::factory()->create(['name' => 'Rotterdam', 'is_active' => true]);
        $this->employee($role, $utrecht, 'Ada', 'Jansen', true);
        $this->employee($role, $rotterdam, 'Bram', 'Bakker', true);

        $kpi = $this->ask('Toon enkel het aantal actieve medewerkers als één getal.', $this->plan('Aantal', [
            'people' => $this->countQuery([$this->active()]),
        ], [
            $this->card('total', 'kpi', 'Medewerkers', 'people', 'summary', 4),
        ]));
        $kpi->assertJsonPath('data.layout.components.0.type', 'kpi');
        $this->assertCount(1, $kpi->json('data.layout.components'));
        $kpi->assertJsonPath('data.datasets.people.summary.value', 2);
        $this->assertSame(1, $kpi->json('data.meta.executedQueries'));

        $table = $this->ask('Een lijst van medewerkers, zonder kaarten of grafiek.', $this->plan('Lijst', [
            'people' => $this->searchQuery([$this->active()]),
        ], [
            $this->table('rows', 'people', 12),
        ]));
        $this->assertSame(['table'], $this->types($table));
        $this->assertSame(['Ada Jansen', 'Bram Bakker'], collect($table->json('data.datasets.people.employees.rows'))->pluck('name')->sort()->values()->all());

        $bar = $this->ask('Een staafdiagram van medewerkers per locatie, verder niets.', $this->plan('Locaties', [
            'people' => $this->searchQuery([$this->active()]),
        ], [
            $this->card('locations', 'bar', 'Per locatie', 'people', 'by_location', 12, [
                'labelKey' => 'label',
                'valueKey' => 'value',
            ]),
        ]));
        $this->assertSame(['bar'], $this->types($bar));
        $labels = collect($bar->json('data.datasets.people.by_location.rows'))->pluck('value', 'label')->all();
        $this->assertSame(1, $labels['Utrecht']);
        $this->assertSame(1, $labels['Rotterdam']);
    }

    public function test_components_can_share_a_query_and_keep_their_order_and_spans(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $this->employee($role, $location, 'Ada', 'Jansen', true);
        $this->employee($role, $location, 'Bram', 'Bakker', true);

        $shared = $this->ask('Geef het totaal en de lijst vanuit dezelfde selectie.', $this->plan('Gedeeld', [
            'people' => $this->searchQuery([$this->active()]),
            'peopleAgain' => $this->searchQuery([$this->active()]),
        ], [
            $this->card('total', 'kpi', 'Medewerkers', 'people', 'summary', 6),
            $this->card('copy', 'kpi', 'Zelfde selectie', 'peopleAgain', 'summary', 6),
            $this->table('rows', 'people', 12),
        ]));
        $shared->assertJsonPath('data.meta.executedQueries', 1);
        $shared->assertJsonPath('data.datasets.people.summary.value', 2);
        $shared->assertJsonPath('data.datasets.peopleAgain.summary.value', 2);
        $this->assertCount(2, $shared->json('data.datasets.people.employees.rows'));

        $ordered = $this->ask('Zet de lijst bovenaan op volle breedte en de kaarten eronder.', $this->plan('Volgorde', [
            'people' => $this->searchQuery([$this->active()]),
        ], [
            $this->table('rows', 'people', 12),
            $this->card('left', 'kpi', 'Links', 'people', 'summary', 3),
            $this->card('right', 'kpi', 'Rechts', 'people', 'summary', 9),
        ]));
        $this->assertSame(['table', 'kpi', 'kpi'], $this->types($ordered));
        $this->assertSame([12, 3, 9], collect($ordered->json('data.layout.components'))->pluck('span')->all());
    }

    public function test_independent_queries_fill_three_kpis_and_a_shared_table(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $skill = Skill::factory()->create(['name' => 'Lassen', 'is_active' => true]);
        $certificate = Certificate::factory()->create(['name' => 'VCA', 'is_active' => true]);
        $ada = $this->employee($role, $location, 'Ada', 'Jansen', true);
        $ada->skills()->attach($skill->id, ['level' => 1]);
        $ada->certificates()->attach($certificate->id, []);
        $this->employee($role, $location, 'Bram', 'Bakker', true);
        $chris = $this->employee($role, $location, 'Chris', 'Cornelisse', true);
        $chris->skills()->attach($skill->id, ['level' => 1]);
        $this->employee($role, $location, 'Dirk', 'Dijkstra', false);

        $response = $this->ask('Drie totalen en daaronder de medewerkerslijst.', $this->plan('Overzicht', [
            'people' => $this->searchQuery([$this->active()]),
            'missingCertificates' => $this->countQuery([$this->active(), $this->absent('certificates')]),
            'missingSkills' => $this->countQuery([$this->active(), $this->absent('skills')]),
        ], [
            $this->card('headcount', 'kpi', 'Medewerkers', 'people', 'summary', 4),
            $this->card('certificates', 'kpi', 'Zonder certificaat', 'missingCertificates', 'summary', 4),
            $this->card('skills', 'kpi', 'Zonder vaardigheid', 'missingSkills', 'summary', 4),
            $this->table('rows', 'people', 12),
        ]));

        $response->assertJsonPath('data.meta.executedQueries', 3);
        $response->assertJsonPath('data.datasets.people.summary.value', 3);
        $response->assertJsonPath('data.datasets.missingCertificates.summary.value', 2);
        $response->assertJsonPath('data.datasets.missingSkills.summary.value', 1);
        $this->assertSame(['kpi', 'kpi', 'kpi', 'table'], $this->types($response));
        $this->assertSame(['Ada Jansen', 'Bram Bakker', 'Chris Cornelisse'], collect($response->json('data.datasets.people.employees.rows'))->pluck('name')->sort()->values()->all());
    }

    public function test_unseen_dutch_and_english_questions_produce_different_plans(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $this->employee($role, $location, 'Ada', 'Jansen', true);

        $dutch = $this->ask('Maak een compacte telling van het personeel.', $this->plan('Telling', [
            'people' => $this->countQuery([$this->active()]),
        ], [
            $this->card('total', 'kpi', 'Personeel', 'people', 'summary', 4),
        ]));
        $english = $this->ask('Build a staff table with no chart.', $this->plan('Staff', [
            'people' => $this->searchQuery([$this->active()]),
        ], [
            $this->table('staff', 'people', 12),
        ]));

        $this->assertSame(['kpi'], $this->types($dutch));
        $this->assertSame(['table'], $this->types($english));
        $this->assertSame('Telling', $dutch->json('data.layout.title'));
        $this->assertSame('Staff', $english->json('data.layout.title'));
    }

    public function test_a_follow_up_can_change_layout_without_a_new_query_and_can_filter(): void
    {
        [$role, $utrecht] = $this->place('Utrecht');
        $rotterdam = EmployeeLocation::factory()->create(['name' => 'Rotterdam', 'is_active' => true]);
        $this->employee($role, $utrecht, 'Ada', 'Jansen', true);
        $this->employee($role, $rotterdam, 'Bram', 'Bakker', true);
        $query = $this->searchQuery([$this->active()]);

        $first = $this->ask('Begin met een kaart en een lijst.', $this->plan('Start', [
            'people' => $query,
        ], [
            $this->card('total', 'kpi', 'Medewerkers', 'people', 'summary', 4),
            $this->table('rows', 'people', 12),
        ]));
        $first->assertJsonPath('data.meta.executedQueries', 1);

        $moved = $this->follow('Zet de tabel bovenaan en maak de kaart even breed.', $first, $this->plan('Start', [
            'people' => $query,
        ], [
            $this->table('rows', 'people', 12),
            $this->card('total', 'kpi', 'Medewerkers', 'people', 'summary', 12),
        ]));
        $moved->assertJsonPath('data.meta.executedQueries', 0);
        $moved->assertJsonPath('data.datasets.people.summary.value', 2);
        $this->assertSame(['table', 'kpi'], $this->types($moved));
        $this->assertSame(12, $moved->json('data.layout.components.1.span'));

        $filtered = $this->follow('Filter het dashboard op Utrecht.', $moved, $this->plan('Utrecht', [
            'people' => $this->searchQuery([$this->active(), $this->location('Utrecht')]),
        ], [
            $this->table('rows', 'people', 12),
        ]));
        $filtered->assertJsonPath('data.meta.executedQueries', 1);
        $filtered->assertJsonPath('data.datasets.people.summary.value', 1);
        $filtered->assertJsonPath('data.datasets.people.employees.rows.0.name', 'Ada Jansen');
    }

    public function test_a_pie_uses_grouped_counts_and_a_line_is_not_rewritten(): void
    {
        [$role, $utrecht] = $this->place('Utrecht');
        $rotterdam = EmployeeLocation::factory()->create(['name' => 'Rotterdam', 'is_active' => true]);
        $this->employee($role, $utrecht, 'Ada', 'Jansen', true);
        $this->employee($role, $rotterdam, 'Bram', 'Bakker', true);

        $pie = $this->ask('Toon de verdeling van medewerkers als taartdiagram.', $this->plan('Verdeling', [
            'people' => $this->searchQuery([$this->active()]),
        ], [
            $this->card('share', 'pie', 'Aandeel', 'people', 'by_location', 8, [
                'labelKey' => 'label',
                'valueKey' => 'value',
            ]),
        ]));
        $pie->assertJsonPath('data.status', 'ok');
        $pie->assertJsonPath('data.layout.components.0.type', 'pie');
        $labels = collect($pie->json('data.datasets.people.by_location.rows'))->pluck('value', 'label');
        $this->assertSame(1, $labels['Utrecht']);
        $this->assertSame(1, $labels['Rotterdam']);

        $donut = $this->ask('Toon dezelfde verdeling als ring.', $this->plan('Ring', [
            'people' => $this->searchQuery([$this->active()]),
        ], [
            $this->card('share', 'donut', 'Aandeel', 'people', 'by_location', 8),
        ]));
        $donut->assertJsonPath('data.layout.components.0.type', 'pie');
        $donut->assertJsonPath('data.layout.components.0.donut', true);

        $line = $this->plan('Trend', [
            'people' => $this->countQuery([$this->active()]),
        ], [
            $this->card('trend', 'line', 'Trend', 'people', 'summary', 8),
        ]);
        $rejected = $this->ask('Toon een lijndiagram van het aantal medewerkers.', $line, $line);
        $rejected->assertJsonPath('data.code', 'PLAN_INVALID');
        $rejected->assertJsonPath('data.layout', null);

        $scatter = $this->plan('Punten', [
            'people' => $this->countQuery([$this->active()]),
        ], [
            $this->card('points', 'scatter', 'Punten', 'people', 'summary', 8),
        ]);
        $this->ask('Vergelijk twee getallen in een spreidingsdiagram.', $scatter, $scatter)
            ->assertJsonPath('data.code', 'PLAN_INVALID')
            ->assertJsonPath('data.layout', null);
    }

    public function test_an_active_employee_dashboard_uses_the_same_population_everywhere(): void
    {
        [$role, $utrecht] = $this->place('Utrecht');
        $advisor = EmployeeRole::factory()->create(['name' => 'Adviseur', 'is_active' => true]);
        $rotterdam = EmployeeLocation::factory()->create(['name' => 'Rotterdam', 'is_active' => true]);
        $this->employee($role, $utrecht, 'Ada', 'Jansen', true);
        $this->employee($advisor, $rotterdam, 'Bram', 'Bakker', true);
        $this->employee($role, $utrecht, 'Cees', 'Smit', false);

        $roles = $this->query('aggregate', [$this->active()]);
        $roles['groupBy'] = 'role';
        $response = $this->ask('Toon een dashboard van alle actieve medewerkers. Geef één KPI met het totale aantal. Geef een staafdiagram van het aantal medewerkers per locatie. Geef een cirkeldiagram van het aantal medewerkers per rol. Geef een donut van het aantal medewerkers per locatie. Sluit af met een tabel als overzicht, met naam, rol en locatie.', $this->plan('Actieve medewerkers overzicht', [
            'people' => $this->searchQuery([$this->active()]),
            'roles' => $roles,
        ], [
            $this->card('total', 'kpi', 'Actieve medewerkers', 'people', 'summary', 4),
            $this->card('locations', 'bar', 'Medewerkers per locatie', 'people', 'by_location', 8, [
                'labelKey' => 'label',
                'valueKey' => 'value',
            ]),
            $this->card('roles', 'pie', 'Per rol', 'roles', 'groups', 6, [
                'labelKey' => 'label',
                'valueKey' => 'value',
            ]),
            $this->card('share', 'donut', 'Medewerkers per locatie', 'people', 'by_location', 6),
            $this->table('overview', 'people', 12),
        ]));

        $response->assertJsonPath('data.status', 'ok');
        $response->assertJsonPath('data.plan.queries.people.filters.0.field', 'is_active');
        $response->assertJsonPath('data.plan.queries.roles.filters.0.field', 'is_active');
        $response->assertJsonPath('data.plan.queries.roles.groupBy', 'role');
        $response->assertJsonPath('data.datasets.people.summary.value', 2);
        $response->assertJsonPath('data.datasets.people.employees.total', 2);
        $this->assertSame(['kpi', 'bar', 'pie', 'pie', 'table'], $this->types($response));
        $response->assertJsonPath('data.layout.components.3.donut', true);
        $locations = collect($response->json('data.datasets.people.by_location.rows'))->pluck('value', 'label');
        $this->assertSame(1, $locations['Utrecht']);
        $this->assertSame(1, $locations['Rotterdam']);
        $this->assertSame(2, $locations->sum());
        $byRole = collect($response->json('data.datasets.roles.groups.rows'))->pluck('value', 'label');
        $this->assertSame(1, $byRole['Monteur']);
        $this->assertSame(1, $byRole['Adviseur']);
        $names = collect($response->json('data.datasets.people.employees.rows'))->pluck('name')->all();
        $this->assertContains('Ada Jansen', $names);
        $this->assertNotContains('Cees Smit', $names);
    }

    public function test_invalid_plans_and_unsupported_data_do_not_reach_the_renderer(): void
    {
        $invalid = $this->ask('Toon een onbekende grafiekvorm.', json_encode([
            'title' => 'Ongeldig',
            'queries' => ['people' => $this->countQuery([$this->active()])],
            'components' => [[
                'id' => 'chart',
                'type' => 'line',
                'title' => 'Cirkel',
                'query' => 'people',
                'dataset' => 'summary',
                'span' => 6,
            ]],
        ], JSON_THROW_ON_ERROR), json_encode([
            'title' => 'Ongeldig',
            'queries' => ['people' => $this->countQuery([$this->active()])],
            'components' => [[
                'id' => 'chart',
                'type' => 'line',
                'title' => 'Cirkel',
                'query' => 'people',
                'dataset' => 'summary',
                'span' => 6,
            ]],
        ], JSON_THROW_ON_ERROR));
        $invalid->assertJsonPath('data.status', 'invalid');
        $invalid->assertJsonPath('data.code', 'PLAN_INVALID');
        $invalid->assertJsonPath('data.layout', null);
        $invalid->assertJsonPath('data.datasets', []);

        $hidden = $this->ask('Toon geboortedata in een tabel.', json_encode([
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
            ]],
            'components' => [$this->table('rows', 'people', 12)],
        ]), json_encode([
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
            ]],
            'components' => [$this->table('rows', 'people', 12)],
        ]));
        $hidden->assertJsonPath('data.status', 'invalid');
        $hidden->assertJsonPath('data.layout', null);

        $binding = $this->ask('Groepeer een zoekopdracht als aggregatie.', json_encode([
            'title' => 'Binding',
            'queries' => ['people' => $this->searchQuery([$this->active()])],
            'components' => [[
                'id' => 'groups',
                'type' => 'bar',
                'title' => 'Groepen',
                'query' => 'people',
                'dataset' => 'groups',
                'span' => 12,
            ]],
        ]), json_encode([
            'title' => 'Binding',
            'queries' => ['people' => $this->searchQuery([$this->active()])],
            'components' => [[
                'id' => 'groups',
                'type' => 'bar',
                'title' => 'Groepen',
                'query' => 'people',
                'dataset' => 'groups',
                'span' => 12,
            ]],
        ]));
        $binding->assertJsonPath('data.status', 'invalid');
        $binding->assertJsonPath('data.datasets', []);

        $this->postJson('/api/v1/insights/query', [
            'plan' => [
                'title' => '<script>',
                'queries' => ['people' => $this->countQuery([$this->active()])],
                'components' => [$this->card('total', 'kpi', 'Medewerkers', 'people', 'summary', 4)],
            ],
        ])->assertStatus(422)->assertJsonPath('code', 'PLAN_INVALID');

        $unavailable = $this->ask('Wie is er dit jaar weggegaan bij het bedrijf?', '{"status":"unavailable"}');
        $unavailable->assertJsonPath('data.status', 'unavailable');
        $unavailable->assertJsonPath('data.code', 'DATA_UNAVAILABLE');
        $unavailable->assertJsonPath('data.layout', null);
        $unavailable->assertJsonPath('data.datasets', []);
    }

    public function test_an_explicit_model_rejection_is_not_replaced_by_a_partial_fallback(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $skill = Skill::factory()->create(['name' => 'Lassen', 'is_active' => true]);
        $ada = $this->employee($role, $location, 'Ada', 'Jansen', true);
        $ada->skills()->attach($skill->id, ['level' => 1]);

        $this->ask('Welke medewerkers hebben vaardigheid Lassen?', '{"status":"unsupported"}')
            ->assertJsonPath('data.status', 'unsupported')
            ->assertJsonPath('data.datasets', [])
            ->assertJsonPath('data.layout', null)
            ->assertJsonPath('data.meta.interpreter', 'model');
    }

    public function test_a_planner_failure_falls_back_and_marks_the_limitation(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $skill = Skill::factory()->create(['name' => 'Lassen', 'is_active' => true]);
        $ada = $this->employee($role, $location, 'Ada', 'Jansen', true);
        $ada->skills()->attach($skill->id, ['level' => 1]);
        $model = new ScriptedLanguageModel([new RuntimeException('unavailable')]);
        config(['insights.model.enabled' => true]);
        $this->app->instance(LanguageModel::class, $model);

        $this->postJson('/api/v1/insights/ask', [
            'question' => 'Welke medewerkers hebben vaardigheid Lassen?',
        ])->assertOk()
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.plan', null)
            ->assertJsonPath('data.meta.interpreter', 'pattern')
            ->assertJsonPath('data.meta.limitation', 'PLANNER_UNAVAILABLE')
            ->assertJsonPath('data.datasets.summary.value', 1);
    }

    public function test_the_non_ai_fallback_still_answers_a_recognized_question(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $this->employee($role, $location, 'Ada', 'Jansen', true);
        $this->employee($role, $location, 'Dirk', 'Dijkstra', false);

        $this->postJson('/api/v1/insights/ask', [
            'question' => "Geef mij een overzicht van alle collega's",
        ])->assertOk()
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.plan', null)
            ->assertJsonPath('data.meta.interpreter', 'semantic')
            ->assertJsonPath('data.datasets.summary.value', 1)
            ->assertJsonPath('data.layout.components.0.type', 'kpi');
    }

    public function test_a_saved_plan_is_executed_again_on_restore(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $skill = Skill::factory()->create(['name' => 'Lassen', 'is_active' => true]);
        $ada = $this->employee($role, $location, 'Ada', 'Jansen', true);
        $ada->skills()->attach($skill->id, ['level' => 1]);

        $this->ask('Bewaar de telling van lassers.', $this->plan('Lassen', [
            'people' => $this->countQuery([$this->active(), [
                'relation' => 'skills',
                'operator' => 'exists',
                'value' => true,
                'filters' => [[
                    'field' => 'name',
                    'operator' => 'contains',
                    'value' => 'Lassen',
                ]],
            ]]),
        ], [
            $this->card('total', 'kpi', 'Lassers', 'people', 'summary', 4),
        ]))->assertJsonPath('data.datasets.people.summary.value', 1);

        $stored = InsightState::query()->first();
        $this->assertNotNull($stored);
        $this->assertStringNotContainsString('Ada', (string) json_encode($stored->definition));

        $ada->skills()->detach();

        $this->getJson('/api/v1/insights/state')
            ->assertOk()
            ->assertJsonPath('data.meta.interpreter', 'restore')
            ->assertJsonPath('data.state.revision', 1)
            ->assertJsonPath('data.datasets.people.summary.value', 0);
    }

    public function test_a_configured_http_model_plans_unseen_prompts(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $ada = $this->employee($role, $location, 'Ada', 'Jansen', true);
        config([
            'insights.model.enabled' => true,
            'insights.model.driver' => 'http',
            'insights.model.url' => 'https://model.test/v1/chat',
            'insights.model.key' => 'super-secret',
            'insights.model.name' => 'gpt-4.1-mini',
            'insights.model.timeout' => 12,
        ]);

        $kpi = [
            'title' => 'Personeelstelling',
            'queries' => ['people' => $this->countQuery([$this->active()])],
            'components' => [$this->card('staff-total', 'kpi', 'Personeel', 'people', 'summary', 4)],
        ];
        $wide = $kpi;
        $wide['components'][0]['span'] = 12;

        Http::fake([
            'https://model.test/*' => Http::sequence()
                ->push(['content' => json_encode($kpi)])
                ->push(['choices' => [['message' => ['content' => json_encode($wide)]]]]),
        ]);

        $first = $this->postJson('/api/v1/insights/ask', [
            'question' => 'Schets een personeelstelling in één kaart.',
        ])->assertOk();
        $first->assertJsonPath('data.meta.interpreter', 'model');
        $first->assertJsonPath('data.layout.components.0.span', 4);
        $first->assertJsonPath('data.datasets.people.summary.value', 1);

        $second = $this->postJson('/api/v1/insights/follow-up', [
            'question' => 'Maak die kaart even breed als het scherm.',
            'plan' => $first->json('data.plan'),
            'baseRevision' => $first->json('data.state.revision'),
        ])->assertOk();
        $second->assertJsonPath('data.layout.components.0.span', 12);
        $second->assertJsonPath('data.meta.executedQueries', 0);
        $second->assertJsonPath('data.datasets.people.summary.value', 1);

        Http::assertSentCount(2);
        $recorded = Http::recorded();
        $firstBody = (string) json_encode($recorded[0][0]->data());
        $secondBody = (string) json_encode($recorded[1][0]->data());
        $this->assertStringContainsString('Schets een personeelstelling', $firstBody);
        $this->assertStringContainsString('catalog', $firstBody);
        $this->assertStringContainsString('gpt-4.1-mini', $firstBody);
        $this->assertStringContainsString('json_object', $firstBody);
        $this->assertStringContainsString('messages', $firstBody);
        $this->assertStringNotContainsString('staff-total', $firstBody);
        $this->assertStringContainsString('staff-total', $secondBody);
        $this->assertStringNotContainsString('date_of_birth', $firstBody);
        $this->assertStringNotContainsString((string) $ada->email, $firstBody);
        $this->assertStringNotContainsString('super-secret', $firstBody);
        $this->assertTrue($recorded[0][0]->hasHeader('Authorization', 'Bearer super-secret'));
    }

    public function test_a_provider_error_is_not_reported_as_an_unsupported_question(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $skill = Skill::factory()->create(['name' => 'Lassen', 'is_active' => true]);
        $ada = $this->employee($role, $location, 'Ada', 'Jansen', true);
        $ada->skills()->attach($skill->id, ['level' => 1]);
        $records = [];
        Log::listen(function (MessageLogged $event) use (&$records): void {
            $records[] = $event;
        });
        config([
            'insights.model.enabled' => true,
            'insights.model.driver' => 'http',
            'insights.model.url' => 'https://api.openai.com/v1/chat/completions',
            'insights.model.key' => 'super-secret',
            'insights.model.name' => 'gpt-4.1-mini',
        ]);
        Http::fake([
            'https://api.openai.com/*' => Http::response([
                'error' => ['message' => 'Incorrect API key provided: super-secret'],
            ], 401),
        ]);

        $response = $this->postJson('/api/v1/insights/ask', [
            'question' => 'Welke medewerkers hebben vaardigheid Lassen?',
        ])->assertOk();

        $response->assertJsonPath('data.status', 'error');
        $response->assertJsonPath('data.code', 'MODEL_PROVIDER_ERROR');
        $response->assertJsonPath('data.meta.planner', 'provider');
        $response->assertJsonPath('data.meta.interpreter', 'model');
        $response->assertJsonPath('data.datasets', []);
        $response->assertJsonPath('data.layout', null);
        $response->assertJsonPath('data.suggestions', []);
        $this->assertStringNotContainsString('super-secret', $response->getContent());

        $provider = collect($records)->first(fn (MessageLogged $event): bool => $event->message === 'insights.model.provider');
        $this->assertInstanceOf(MessageLogged::class, $provider);
        $this->assertSame(401, $provider->context['http_status'] ?? null);
        foreach ($records as $event) {
            $encoded = json_encode([$event->message, $event->context]);
            $this->assertIsString($encoded);
            $this->assertStringNotContainsString('super-secret', $encoded);
        }
        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer super-secret')
            && ! str_contains((string) json_encode($request->data()), 'super-secret'));
    }

    public function test_absence_wording_and_an_or_list_become_two_kpis_and_one_table(): void
    {
        [$role, $location] = $this->place('Utrecht');
        $skill = Skill::factory()->create(['name' => 'Lassen', 'is_active' => true]);
        $certificate = Certificate::factory()->create(['name' => 'VCA', 'is_active' => true]);
        $ada = $this->employee($role, $location, 'Ada', 'Jansen', true);
        $ada->skills()->attach($skill->id, ['level' => 1]);
        $bram = $this->employee($role, $location, 'Bram', 'Bakker', true);
        $bram->certificates()->attach($certificate->id, []);
        $chris = $this->employee($role, $location, 'Chris', 'Cornelisse', true);
        $chris->skills()->attach($skill->id, ['level' => 1]);
        $chris->certificates()->attach($certificate->id, []);
        $this->employee($role, $location, 'Dirk', 'Dijkstra', false);

        $response = $this->ask('Geef mij twee KPI kaarten voor medewerkers zonder certificaten en zonder skills, plus een tabel.', json_encode([
            'title' => 'Ontbrekend',
            'queries' => [
                'withoutCertificates' => $this->countQuery([
                    $this->active(),
                    ['field' => 'certificates', 'operator' => 'is_empty'],
                ]),
                'withoutSkills' => $this->countQuery([
                    $this->active(),
                    ['field' => 'skills', 'operator' => 'is_empty'],
                ]),
                'either' => $this->searchQuery([
                    $this->active(),
                    ['or' => [
                        ['field' => 'certificates', 'operator' => 'is_empty'],
                        ['field' => 'skills', 'operator' => 'is_empty'],
                    ]],
                ]),
            ],
            'components' => [
                ['type' => 'kpi', 'title' => 'Zonder certificaten', 'query' => 'withoutCertificates', 'dataset' => 'summary'],
                ['type' => 'kpi', 'title' => 'Zonder skills', 'query' => 'withoutSkills', 'dataset' => 'summary'],
                ['type' => 'table', 'title' => 'Medewerkers', 'query' => 'either', 'dataset' => 'employees'],
            ],
        ], JSON_THROW_ON_ERROR));

        $response->assertJsonPath('data.status', 'ok');
        $response->assertJsonPath('data.datasets.withoutCertificates.summary.value', 1);
        $response->assertJsonPath('data.datasets.withoutSkills.summary.value', 1);
        $response->assertJsonPath('data.datasets.either.employees.total', 2);
        $this->assertSame(['kpi', 'kpi', 'table'], $this->types($response));
        $this->assertSame(
            ['Ada Jansen', 'Bram Bakker'],
            collect($response->json('data.datasets.either.employees.rows'))->pluck('name')->sort()->values()->all(),
        );

        $shaped = $this->ask('Zelfde overzicht, andere schrijfwijze.', json_encode([
            'title' => 'Ontbrekend',
            'queries' => [
                'no_certificates' => [
                    'resource' => 'employee',
                    'operation' => 'count',
                    'filters' => [
                        $this->active(),
                        $this->absent('certificates'),
                    ],
                ],
                'no_skills' => [
                    'resource' => 'employee',
                    'operation' => 'count',
                    'filters' => [
                        $this->active(),
                        $this->absent('skills'),
                    ],
                ],
                'search_no_cert_skills' => [
                    'resource' => 'employee',
                    'operation' => 'search',
                    'filters' => [
                        $this->active(),
                        ['operator' => 'or', 'value' => [
                            $this->absent('certificates'),
                            $this->absent('skills'),
                        ]],
                    ],
                    'sort' => [['field' => 'role', 'direction' => 'asc']],
                ],
            ],
            'components' => [
                ['id' => 'kpi-without-certificates', 'type' => 'kpi', 'title' => 'Zonder certificaten', 'query' => 'no_certificates', 'dataset' => 'summary', 'span' => 4],
                ['id' => 'kpi-without-skills', 'type' => 'kpi', 'title' => 'Zonder skills', 'query' => 'no_skills', 'dataset' => 'summary', 'span' => 4],
                ['id' => 'table-either', 'type' => 'table', 'title' => 'Medewerkers', 'query' => 'search_no_cert_skills', 'dataset' => 'employees', 'span' => 12, 'columns' => [
                    ['key' => 'first_name', 'label' => 'Voornaam'],
                    ['key' => 'last_name', 'label' => 'Achternaam'],
                ]],
            ],
        ], JSON_THROW_ON_ERROR));

        $shaped->assertJsonPath('data.status', 'ok');
        $shaped->assertJsonPath('data.datasets.no_certificates.summary.value', 1);
        $shaped->assertJsonPath('data.datasets.no_skills.summary.value', 1);
        $shaped->assertJsonPath('data.datasets.search_no_cert_skills.employees.total', 2);
    }

    /**
     * @return \Illuminate\Testing\TestResponse
     */
    private function ask(string $question, string ...$replies)
    {
        $model = new ScriptedLanguageModel($replies);
        config(['insights.model.enabled' => true]);
        $this->app->instance(LanguageModel::class, $model);

        return $this->postJson('/api/v1/insights/ask', ['question' => $question])->assertOk();
    }

    /**
     * @param  \Illuminate\Testing\TestResponse  $current
     * @return \Illuminate\Testing\TestResponse
     */
    private function follow(string $question, $current, string $reply)
    {
        $model = new ScriptedLanguageModel([$reply]);
        config(['insights.model.enabled' => true]);
        $this->app->instance(LanguageModel::class, $model);

        return $this->postJson('/api/v1/insights/follow-up', [
            'question' => $question,
            'plan' => $current->json('data.plan'),
            'baseRevision' => $current->json('data.state.revision'),
        ])->assertOk();
    }

    /**
     * @param  \Illuminate\Testing\TestResponse  $response
     * @return list<string>
     */
    private function types($response): array
    {
        return collect($response->json('data.layout.components'))->pluck('type')->all();
    }

    /**
     * @param  array<string, mixed>  $queries
     * @param  list<array<string, mixed>>  $components
     */
    private function plan(string $title, array $queries, array $components): string
    {
        return json_encode([
            'title' => $title,
            'queries' => $queries,
            'components' => $components,
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    private function searchQuery(array $filters): array
    {
        return $this->query('search', $filters);
    }

    /**
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    private function countQuery(array $filters): array
    {
        return $this->query('count', $filters);
    }

    /**
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    private function query(string $operation, array $filters): array
    {
        return [
            'schemaVersion' => 1,
            'resource' => 'employee',
            'operation' => $operation,
            'filters' => $filters,
            'fields' => ['first_name', 'last_name'],
            'sort' => [['field' => 'last_name', 'direction' => 'asc']],
            'pagination' => ['page' => 1, 'perPage' => 25],
            'groupBy' => null,
            'measure' => 'employees',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function active(): array
    {
        return ['field' => 'is_active', 'operator' => 'equals', 'value' => true];
    }

    /**
     * @return array<string, mixed>
     */
    private function absent(string $relation): array
    {
        return ['relation' => $relation, 'operator' => 'exists', 'value' => false];
    }

    /**
     * @return array<string, mixed>
     */
    private function location(string $name): array
    {
        return [
            'relation' => 'location',
            'operator' => 'exists',
            'value' => true,
            'filters' => [[
                'field' => 'name',
                'operator' => 'contains',
                'value' => $name,
            ]],
        ];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function card(string $id, string $type, string $title, string $query, string $dataset, int $span, array $extra = []): array
    {
        return array_merge([
            'id' => $id,
            'type' => $type,
            'title' => $title,
            'query' => $query,
            'dataset' => $dataset,
            'span' => $span,
        ], $extra);
    }

    /**
     * @return array<string, mixed>
     */
    private function table(string $id, string $query, int $span): array
    {
        return $this->card($id, 'table', 'Medewerkers', $query, 'employees', $span, [
            'columns' => [
                ['key' => 'name', 'label' => 'Naam'],
            ],
            'select' => ['action' => 'openDetail', 'idKey' => 'id'],
        ]);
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
