<?php

namespace Domain\Insights\Presentation;

use Domain\Insights\Planning\DashboardPlan;
use Domain\Insights\Query\QueryDefinition;

final class DashboardComposer
{
    /**
     * @param  array<string, mixed>  $datasets
     * @param  array{titleKey?: string, titleParams?: array<string, string>, presentation?: string}|null  $hint
     * @return array<string, mixed>
     */
    public function compose(QueryDefinition $query, array $datasets, ?array $hint): array
    {
        $titleKey = $hint['titleKey'] ?? 'INSIGHTS_TITLE_RESULTS';
        $titleParams = $hint['titleParams'] ?? [];
        $presentation = $hint['presentation'] ?? 'full';
        $components = [
            [
                'type' => 'kpi',
                'titleKey' => $query->measure === 'skill_links' ? 'INSIGHTS_KPI_SKILL_LINKS' : 'INSIGHTS_KPI_EMPLOYEES',
                'dataset' => 'summary',
            ],
        ];

        $groups = $datasets['by_location']['rows'] ?? [];
        $hasChart = is_array($groups) && count($groups) > 0 && $presentation !== 'table';
        $byRole = $query->groupBy === 'role';
        if ($hasChart) {
            $chart = [
                'type' => 'bar',
                'titleKey' => $byRole ? 'INSIGHTS_CHART_ROLE' : 'INSIGHTS_CHART_LOCATION',
                'dataset' => 'by_location',
                'labelKey' => 'label',
                'valueKey' => 'value',
            ];
            if (! $byRole) {
                $chart['select'] = [
                    'action' => 'filterDataset',
                    'dataset' => 'employees',
                    'field' => 'location',
                ];
            }
            $components[] = $chart;
        }

        if ($presentation !== 'chart' || ! $hasChart) {
            if ($query->operation === 'aggregate') {
                $components[] = [
                    'type' => 'table',
                    'titleKey' => 'INSIGHTS_TABLE_GROUPS',
                    'dataset' => 'groups',
                    'columns' => [
                        ['key' => 'label', 'labelKey' => $byRole ? 'INSIGHTS_COL_ROLE' : 'INSIGHTS_COL_LOCATION'],
                        ['key' => 'value', 'labelKey' => 'INSIGHTS_COL_VALUE'],
                    ],
                ];
            } else {
                $components[] = [
                    'type' => 'table',
                    'titleKey' => 'INSIGHTS_TABLE_EMPLOYEES',
                    'dataset' => 'employees',
                    'columns' => [
                        ['key' => 'name', 'labelKey' => 'INSIGHTS_COL_NAME'],
                        ['key' => 'role', 'labelKey' => 'INSIGHTS_COL_ROLE'],
                        ['key' => 'location', 'labelKey' => 'INSIGHTS_COL_LOCATION'],
                        ['key' => 'skills', 'labelKey' => 'INSIGHTS_COL_SKILLS'],
                    ],
                    'select' => [
                        'action' => 'openDetail',
                        'idKey' => 'id',
                    ],
                ];
            }
        }

        return [
            'schemaVersion' => 1,
            'titleKey' => $titleKey,
            'titleParams' => $titleParams,
            'components' => $this->spans($components),
        ];
    }

    /**
     * Binds executed datasets to a plan without changing component order or spans.
     *
     * @return array<string, mixed>
     */
    public function assemble(DashboardPlan $plan): array
    {
        $components = [];
        foreach ($plan->components as $component) {
            $components[] = $component;
        }

        return [
            'schemaVersion' => 1,
            'title' => $plan->title,
            'components' => $components,
        ];
    }

    /**
     * @param  array<string, mixed>  $datasets
     * @return array<string, mixed>
     */
    public function fallback(array $datasets): array
    {
        return [
            'schemaVersion' => 1,
            'titleKey' => 'INSIGHTS_TITLE_RESULTS',
            'titleParams' => [],
            'components' => $this->spans([[
                'type' => 'table',
                'titleKey' => 'INSIGHTS_TABLE_EMPLOYEES',
                'dataset' => isset($datasets['employees']) ? 'employees' : 'groups',
                'columns' => isset($datasets['employees'])
                    ? [
                        ['key' => 'name', 'labelKey' => 'INSIGHTS_COL_NAME'],
                        ['key' => 'role', 'labelKey' => 'INSIGHTS_COL_ROLE'],
                        ['key' => 'location', 'labelKey' => 'INSIGHTS_COL_LOCATION'],
                    ]
                    : [
                        ['key' => 'label', 'labelKey' => 'INSIGHTS_COL_LOCATION'],
                        ['key' => 'value', 'labelKey' => 'INSIGHTS_COL_VALUE'],
                    ],
            ]]),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $components
     * @return list<array<string, mixed>>
     */
    private function spans(array $components): array
    {
        foreach ($components as $index => $component) {
            $components[$index]['span'] = match ($component['type'] ?? '') {
                'table' => 12,
                'bar' => 8,
                default => 4,
            };
        }

        return $components;
    }
}
