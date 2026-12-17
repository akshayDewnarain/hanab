<?php

namespace Tests\Unit\Insights;

use Domain\Insights\Refinement\DefinitionDiff;
use PHPUnit\Framework\TestCase;

class DefinitionDiffTest extends TestCase
{
    public function test_it_reports_a_visualization_change_and_an_added_filter(): void
    {
        $previous = $this->definition('table', [], 'employees', 'location', [['field' => 'last_name', 'direction' => 'asc']]);
        $updated = $this->definition('bar', [[
            'field' => 'is_active',
            'operator' => 'equals',
            'value' => true,
        ]], 'employees', 'location', [['field' => 'last_name', 'direction' => 'asc']]);

        $changes = DefinitionDiff::compare($previous, null, $updated, null);

        $this->assertSame([
            ['type' => 'visualization_changed', 'from' => 'table', 'to' => 'bar'],
            ['type' => 'filter_added', 'field' => 'is_active', 'value' => true],
        ], $changes);
    }

    public function test_reordered_filters_and_components_are_unchanged(): void
    {
        $filters = [
            ['field' => 'is_active', 'operator' => 'equals', 'value' => true],
            ['relation' => 'skills', 'operator' => 'exists', 'value' => false],
        ];
        $left = $this->definition('table', $filters, 'employees', null, [['field' => 'last_name', 'direction' => 'asc']]);
        $right = $this->definition('table', array_reverse($filters), 'employees', null, [['direction' => 'asc', 'field' => 'last_name']]);
        $right['components'] = [
            ['type' => 'kpi', 'title' => 'Totaal'],
            ['type' => 'table', 'title' => 'Lijst'],
        ];
        $left['components'] = [
            ['title' => 'Lijst', 'type' => 'table'],
            ['title' => 'Totaal', 'type' => 'kpi'],
        ];

        $this->assertSame([], DefinitionDiff::compare($left, null, $right, null));
    }

    public function test_it_detects_removed_filters_metrics_grouping_and_sorting(): void
    {
        $previous = $this->definition('kpi', [[
            'field' => 'is_active',
            'operator' => 'equals',
            'value' => true,
        ]], 'skill_links', 'role', [['field' => 'last_name', 'direction' => 'desc']]);
        $updated = $this->definition('bar', [], 'employees', 'location', [['field' => 'first_name', 'direction' => 'asc']]);

        $types = array_column(DefinitionDiff::compare($previous, null, $updated, null) ?? [], 'type');

        $this->assertContains('visualization_changed', $types);
        $this->assertContains('filter_removed', $types);
        $this->assertContains('metric_changed', $types);
        $this->assertContains('grouping_changed', $types);
        $this->assertContains('sort_removed', $types);
        $this->assertContains('sort_added', $types);
    }

    public function test_a_missing_definition_is_not_compared(): void
    {
        $definition = $this->definition('table', [], 'employees', 'location', []);

        $this->assertNull(DefinitionDiff::compare(null, null, $definition, null));
        $this->assertNull(DefinitionDiff::compare($definition, null, ['title' => 'Oud'], null));
    }

    /**
     * @param  list<array<string, mixed>>  $filters
     * @param  list<array<string, mixed>>  $sort
     * @return array<string, mixed>
     */
    private function definition(string $visual, array $filters, string $measure, ?string $groupBy, array $sort): array
    {
        return [
            'schemaVersion' => 1,
            'resource' => 'employee',
            'operation' => 'aggregate',
            'filters' => $filters,
            'fields' => ['first_name', 'last_name'],
            'sort' => $sort,
            'pagination' => ['page' => 1, 'perPage' => 25],
            'groupBy' => $groupBy,
            'measure' => $measure,
            'components' => [[
                'type' => $visual,
                'title' => 'Resultaat',
            ]],
        ];
    }
}
