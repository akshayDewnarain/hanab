<?php

namespace Domain\Insights\Planning;

/**
 * Registered dashboard components the planner may combine.
 * Descriptions name capabilities. They do not name questions.
 */
final class ComponentCatalog
{
    /**
     * @return array<string, mixed>
     */
    public function describe(): array
    {
        return [
            'schemaVersion' => DashboardPlan::SCHEMA_VERSION,
            'gridColumns' => 12,
            'span' => ['min' => 1, 'max' => 12],
            'maxQueries' => DashboardPlan::MAX_QUERIES,
            'maxComponents' => DashboardPlan::MAX_COMPONENTS,
            'filters' => [
                'operators' => ['equals', 'contains', 'in', 'exists', 'is_null', 'or'],
                'combine' => 'and',
                'absence' => [
                    ['relation' => 'certificates', 'operator' => 'exists', 'value' => false],
                    ['relation' => 'skills', 'operator' => 'exists', 'value' => false],
                ],
            ],
            'datasetPaths' => [
                'summary' => ['kind' => 'scalar', 'operations' => ['search', 'count', 'aggregate']],
                'employees' => ['kind' => 'collection', 'operations' => ['search', 'count']],
                'by_location' => ['kind' => 'collection', 'operations' => ['search', 'count', 'aggregate']],
                'groups' => ['kind' => 'collection', 'operations' => ['aggregate']],
            ],
            'components' => [
                [
                    'type' => 'kpi',
                    'dataset' => 'summary',
                    'kind' => 'scalar',
                ],
                [
                    'type' => 'bar',
                    'datasets' => ['by_location', 'groups'],
                    'kind' => 'collection',
                    'labelKey' => 'label',
                    'valueKey' => 'value',
                ],
                [
                    'type' => 'pie',
                    'datasets' => ['by_location', 'groups'],
                    'kind' => 'collection',
                    'labelKey' => 'label',
                    'valueKey' => 'value',
                    'donut' => 'optional boolean',
                ],
                [
                    'type' => 'table',
                    'datasets' => ['employees', 'groups', 'by_location'],
                    'kind' => 'collection',
                    'columnKeys' => self::COLUMN_KEYS,
                    'actions' => ['openDetail'],
                ],
            ],
        ];
    }

    /**
     * @var list<string>
     */
    public const COLUMN_KEYS = [
        'name',
        'first_name',
        'last_name',
        'initials',
        'employee_number',
        'business_email',
        'business_phone',
        'employment_type',
        'start_date',
        'is_active',
        'role',
        'location',
        'skills',
        'label',
        'value',
    ];
}
