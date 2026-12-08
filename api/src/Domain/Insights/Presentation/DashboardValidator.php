<?php

namespace Domain\Insights\Presentation;

final class DashboardValidator
{
    private const TYPES = ['kpi', 'table', 'bar'];

    private const TITLE_KEYS = [
        'INSIGHTS_TITLE_SKILL',
        'INSIGHTS_TITLE_CERTIFICATE',
        'INSIGHTS_TITLE_DISTRIBUTION',
        'INSIGHTS_TITLE_MISSING',
        'INSIGHTS_TITLE_LOCATIONS',
        'INSIGHTS_TITLE_RESULTS',
        'INSIGHTS_TITLE_DIRECTORY',
        'INSIGHTS_TITLE_ROLES',
        'INSIGHTS_TITLE_LOCATION',
        'INSIGHTS_TITLE_CHART',
        'INSIGHTS_TITLE_TABLE',
        'INSIGHTS_KPI_EMPLOYEES',
        'INSIGHTS_KPI_SKILL_LINKS',
        'INSIGHTS_CHART_LOCATION',
        'INSIGHTS_CHART_ROLE',
        'INSIGHTS_TABLE_EMPLOYEES',
        'INSIGHTS_TABLE_GROUPS',
        'INSIGHTS_COL_NAME',
        'INSIGHTS_COL_ROLE',
        'INSIGHTS_COL_LOCATION',
        'INSIGHTS_COL_SKILLS',
        'INSIGHTS_COL_VALUE',
    ];

    /**
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $datasets
     */
    public function valid(array $layout, array $datasets): bool
    {
        if (($layout['schemaVersion'] ?? null) !== 1) {
            return false;
        }
        if (! in_array($layout['titleKey'] ?? null, self::TITLE_KEYS, true)) {
            return false;
        }
        $components = $layout['components'] ?? null;
        if (! is_array($components) || $components === [] || count($components) > 8) {
            return false;
        }

        foreach ($components as $component) {
            if (! is_array($component) || ! in_array($component['type'] ?? null, self::TYPES, true)) {
                return false;
            }
            if (! in_array($component['titleKey'] ?? null, self::TITLE_KEYS, true)) {
                return false;
            }
            $dataset = $component['dataset'] ?? null;
            if (! is_string($dataset) || ! isset($datasets[$dataset])) {
                return false;
            }
            $kind = $datasets[$dataset]['kind'] ?? null;
            if ($component['type'] === 'kpi' && $kind !== 'scalar') {
                return false;
            }
            if ($component['type'] !== 'kpi' && $kind !== 'collection') {
                return false;
            }
            if ($component['type'] === 'table') {
                $columns = $component['columns'] ?? null;
                if (! is_array($columns) || $columns === []) {
                    return false;
                }
                foreach ($columns as $column) {
                    if (! is_array($column) || ! is_string($column['key'] ?? null) || ! in_array($column['labelKey'] ?? null, self::TITLE_KEYS, true)) {
                        return false;
                    }
                }
            }
        }

        return true;
    }
}
