<?php

namespace Domain\Insights\Planning;

use Domain\Insights\InsightException;
use Domain\Insights\Query\QueryDefinition;
use Domain\Insights\Query\QueryValidator;

/**
 * Accepts a dashboard plan only when every query and component stays inside the registry.
 */
final class DashboardPlanValidator
{
    private const DATASETS = [
        'summary' => ['kind' => 'scalar', 'operations' => ['search', 'count', 'aggregate'], 'types' => ['kpi']],
        'employees' => ['kind' => 'collection', 'operations' => ['search', 'count'], 'types' => ['table']],
        'by_location' => ['kind' => 'collection', 'operations' => ['search', 'count', 'aggregate'], 'types' => ['bar', 'pie', 'table']],
        'groups' => ['kind' => 'collection', 'operations' => ['aggregate'], 'types' => ['bar', 'pie', 'table']],
    ];

    public function __construct(private QueryValidator $queries) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function validate(array $payload): DashboardPlan
    {
        $errors = [];
        if (($payload['schemaVersion'] ?? DashboardPlan::SCHEMA_VERSION) !== DashboardPlan::SCHEMA_VERSION) {
            $errors[] = 'schemaVersion';
        }

        $title = $this->plain($payload['title'] ?? null, 80);
        if ($title === null) {
            $errors[] = 'title';
        }

        $queries = $payload['queries'] ?? null;
        if (! is_array($queries) || $queries === [] || count($queries) > DashboardPlan::MAX_QUERIES) {
            $errors[] = 'queries';
            $queries = [];
        }

        $parsedQueries = [];
        foreach ($queries as $name => $query) {
            if (! is_string($name) || preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,60}$/', $name) !== 1 || ! is_array($query)) {
                $errors[] = 'queries';

                continue;
            }
            try {
                $parsedQueries[$name] = $this->queries->validate($query);
            } catch (InsightException $exception) {
                foreach ($exception->errors as $error) {
                    $errors[] = 'queries.'.$name.'.'.$error;
                }
            }
        }

        $components = $payload['components'] ?? null;
        if (! is_array($components) || $components === [] || count($components) > DashboardPlan::MAX_COMPONENTS) {
            $errors[] = 'components';
            $components = [];
        }

        $parsedComponents = [];
        $ids = [];
        foreach ($components as $component) {
            $parsed = $this->component(is_array($component) ? $component : [], $parsedQueries, $ids, $errors);
            if ($parsed !== null) {
                $ids[] = $parsed['id'];
                $parsedComponents[] = $parsed;
            }
        }

        if ($errors !== []) {
            throw new InsightException('PLAN_INVALID', 'The dashboard plan is not allowed.', array_values(array_unique($errors)));
        }

        return new DashboardPlan(DashboardPlan::SCHEMA_VERSION, (string) $title, $parsedQueries, $parsedComponents);
    }

    /**
     * Confirms the executed datasets still match the components that will be rendered.
     *
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $datasets
     */
    public function bound(array $layout, array $datasets): bool
    {
        $components = $layout['components'] ?? null;
        if (! is_array($components) || $components === []) {
            return false;
        }

        foreach ($components as $component) {
            if (! is_array($component)) {
                return false;
            }
            $query = $component['query'] ?? null;
            $path = $component['dataset'] ?? null;
            $type = $component['type'] ?? null;
            $group = is_string($query) ? ($datasets[$query] ?? null) : null;
            $dataset = is_array($group) && is_string($path) ? ($group[$path] ?? null) : null;
            if (! is_array($dataset)) {
                return false;
            }
            $kind = $dataset['kind'] ?? null;
            if ($type === 'kpi' && $kind !== 'scalar') {
                return false;
            }
            if ($type !== 'kpi' && $kind !== 'collection') {
                return false;
            }
            if ($type === 'bar' || $type === 'pie') {
                $rows = $dataset['rows'] ?? null;
                if (! is_array($rows)) {
                    return false;
                }
            }
            if ($type === 'table') {
                $columns = $component['columns'] ?? null;
                if (! is_array($columns) || $columns === []) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $component
     * @param  array<string, QueryDefinition>  $queries
     * @param  list<string>  $ids
     * @param  list<string>  $errors
     * @return array<string, mixed>|null
     */
    private function component(array $component, array $queries, array $ids, array &$errors): ?array
    {
        $id = $component['id'] ?? null;
        if (! is_string($id) || preg_match('/^[a-z][a-z0-9-]{0,40}$/', $id) !== 1 || in_array($id, $ids, true)) {
            $errors[] = 'components.id';

            return null;
        }

        $type = $component['type'] ?? null;
        if (! is_string($type) || ! in_array($type, ['kpi', 'bar', 'pie', 'table'], true)) {
            $errors[] = 'components.type';

            return null;
        }

        $title = $this->plain($component['title'] ?? null, 80);
        if ($title === null) {
            $errors[] = 'components.title';

            return null;
        }

        $queryName = $component['query'] ?? null;
        $dataset = $component['dataset'] ?? null;
        $query = is_string($queryName) ? ($queries[$queryName] ?? null) : null;
        $rule = is_string($dataset) ? (self::DATASETS[$dataset] ?? null) : null;
        if (! $query instanceof QueryDefinition || ! is_array($rule) || ! in_array($type, $rule['types'], true) || ! in_array($query->operation, $rule['operations'], true)) {
            $errors[] = 'components.dataset';

            return null;
        }

        $span = $component['span'] ?? null;
        if (! is_int($span) || $span < 1 || $span > 12) {
            $errors[] = 'components.span';

            return null;
        }

        $parsed = [
            'id' => $id,
            'type' => $type,
            'title' => $title,
            'query' => $queryName,
            'dataset' => $dataset,
            'span' => $span,
        ];

        if ($type === 'table') {
            $columns = $this->columns($component['columns'] ?? null, $errors);
            if ($columns === null) {
                return null;
            }
            $parsed['columns'] = $columns;
            $select = $this->select($component['select'] ?? null, $errors);
            if ($select === false) {
                return null;
            }
            if (is_array($select)) {
                $parsed['select'] = $select;
            }
        }

        if ($type === 'bar' || $type === 'pie') {
            if (($component['labelKey'] ?? 'label') !== 'label' || ($component['valueKey'] ?? 'value') !== 'value') {
                $errors[] = 'components.mapping';

                return null;
            }
            $parsed['labelKey'] = 'label';
            $parsed['valueKey'] = 'value';
        }

        if ($type === 'pie' && array_key_exists('donut', $component)) {
            if ($component['donut'] !== true) {
                $errors[] = 'components.donut';

                return null;
            }
            $parsed['donut'] = true;
        }

        return $parsed;
    }

    /**
     * @param  list<string>  $errors
     * @return list<array{key: string, label: string}>|null
     */
    private function columns(mixed $columns, array &$errors): ?array
    {
        if (! is_array($columns) || $columns === []) {
            $errors[] = 'components.columns';

            return null;
        }

        $parsed = [];
        foreach ($columns as $column) {
            $key = is_array($column) ? ($column['key'] ?? null) : null;
            $label = is_array($column) ? $this->plain($column['label'] ?? null, 40) : null;
            if (! is_string($key) || ! in_array($key, ComponentCatalog::COLUMN_KEYS, true) || $label === null) {
                $errors[] = 'components.columns';

                continue;
            }
            $parsed[] = ['key' => $key, 'label' => $label];
        }

        if ($parsed === []) {
            $errors[] = 'components.columns';

            return null;
        }

        return $parsed;
    }

    /**
     * @param  list<string>  $errors
     * @return array{action: string, idKey: string}|false|null
     */
    private function select(mixed $select, array &$errors): array|false|null
    {
        if ($select === null) {
            return null;
        }
        if (! is_array($select) || ($select['action'] ?? null) !== 'openDetail' || ($select['idKey'] ?? 'id') !== 'id') {
            $errors[] = 'components.action';

            return false;
        }

        return ['action' => 'openDetail', 'idKey' => 'id'];
    }

    private function plain(mixed $value, int $max): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
        if ($text === '' || mb_strlen($text) > $max || preg_match('/[<>]/', $text) === 1) {
            return null;
        }

        return $text;
    }
}
