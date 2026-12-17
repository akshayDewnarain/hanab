<?php

namespace Domain\Insights\Query;

use Domain\Insights\InsightException;
use Domain\Insights\Semantic\SemanticRegistry;

final class QueryValidator
{
    private const OPERATORS = ['equals', 'contains', 'in', 'exists', 'is_null', 'or'];

    public function __construct(private SemanticRegistry $registry) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function validate(array $payload): QueryDefinition
    {
        $errors = [];
        $version = $payload['schemaVersion'] ?? null;
        if ($version !== QueryDefinition::SCHEMA_VERSION) {
            $errors[] = 'schemaVersion';
        }

        $resourceName = $payload['resource'] ?? null;
        $resource = is_string($resourceName) ? $this->registry->resource($resourceName) : [];
        if ($resource === [] || ($resource['queryable'] ?? false) !== true) {
            $errors[] = 'resource';
        }

        $operation = $payload['operation'] ?? null;
        if (! is_string($operation) || ! in_array($operation, $resource['operations'] ?? [], true)) {
            $errors[] = 'operation';
        }

        $filters = $payload['filters'] ?? [];
        if (! is_array($filters)) {
            $errors[] = 'filters';
            $filters = [];
        }
        if (count($filters) > QueryDefinition::MAX_FILTERS) {
            $errors[] = 'filters';
        }

        $parsedFilters = [];
        foreach ($filters as $filter) {
            if (! is_array($filter)) {
                $errors[] = 'filters';

                continue;
            }
            $parsed = $this->filter($filter, $resource, 1, $errors);
            if ($parsed !== null) {
                $parsedFilters[] = $parsed;
            }
        }

        $fields = $payload['fields'] ?? [];
        if (! is_array($fields)) {
            $errors[] = 'fields';
            $fields = [];
        }
        $allowedFields = array_keys($resource['fields'] ?? []);
        $selected = [];
        foreach ($fields as $field) {
            if (! is_string($field) || ! in_array($field, $allowedFields, true)) {
                $errors[] = 'fields';

                continue;
            }
            $selected[] = $field;
        }
        $selected = array_values(array_unique($selected));

        $sort = $payload['sort'] ?? [];
        if (! is_array($sort)) {
            $errors[] = 'sort';
            $sort = [];
        }
        $parsedSort = [];
        foreach ($sort as $item) {
            $field = is_array($item) ? ($item['field'] ?? null) : null;
            $direction = is_array($item) ? strtolower((string) ($item['direction'] ?? '')) : '';
            $meta = is_string($field) ? ($resource['fields'][$field] ?? null) : null;
            if (! is_array($meta) || ($meta['sortable'] ?? false) !== true || ! in_array($direction, ['asc', 'desc'], true)) {
                $errors[] = 'sort';

                continue;
            }
            $parsedSort[] = ['field' => $field, 'direction' => $direction];
        }

        $pagination = is_array($payload['pagination'] ?? null) ? $payload['pagination'] : [];
        $page = $pagination['page'] ?? 1;
        $perPage = $pagination['perPage'] ?? 25;
        if (! is_int($page) || $page < 1 || $page > 100) {
            $errors[] = 'pagination.page';
            $page = 1;
        }
        if (! is_int($perPage) || $perPage < 1 || $perPage > QueryDefinition::MAX_PER_PAGE) {
            $errors[] = 'pagination.perPage';
            $perPage = 25;
        }

        $groupBy = $payload['groupBy'] ?? null;
        if ($operation === 'aggregate') {
            if (! is_string($groupBy) || ! in_array($groupBy, $resource['groupBy'] ?? [], true)) {
                $errors[] = 'groupBy';
            }
        } elseif ($groupBy !== null) {
            $errors[] = 'groupBy';
        }

        $measure = $payload['measure'] ?? 'employees';
        if (! is_string($measure) || ! in_array($measure, $resource['measures'] ?? [], true)) {
            $errors[] = 'measure';
            $measure = 'employees';
        }

        if ($errors !== []) {
            throw new InsightException('INVALID_QUERY', 'The query is not allowed.', array_values(array_unique($errors)));
        }

        return new QueryDefinition(
            schemaVersion: QueryDefinition::SCHEMA_VERSION,
            resource: (string) $resourceName,
            operation: (string) $operation,
            filters: $parsedFilters,
            fields: $selected,
            sort: $parsedSort,
            page: $page,
            perPage: $perPage,
            groupBy: is_string($groupBy) ? $groupBy : null,
            measure: $measure,
        );
    }

    /**
     * @param  array<string, mixed>  $filter
     * @param  array<string, mixed>  $resource
     * @param  list<string>  $errors
     */
    private function filter(array $filter, array $resource, int $depth, array &$errors): ?QueryFilter
    {
        if ($depth > QueryDefinition::MAX_DEPTH) {
            $errors[] = 'filters';

            return null;
        }

        $relation = $filter['relation'] ?? null;
        $field = $filter['field'] ?? null;
        $operator = $filter['operator'] ?? null;
        if (! is_string($operator) || ! in_array($operator, self::OPERATORS, true)) {
            $errors[] = 'operator';

            return null;
        }

        if ($operator === 'or') {
            $children = $filter['filters'] ?? null;
            if (! is_array($children) || count($children) < 2 || count($children) > QueryDefinition::MAX_FILTERS) {
                $errors[] = 'filters';

                return null;
            }
            $nested = [];
            foreach ($children as $child) {
                if (! is_array($child)) {
                    $errors[] = 'filters';

                    continue;
                }
                $parsedChild = $this->filter($child, $resource, $depth + 1, $errors);
                if ($parsedChild !== null) {
                    $nested[] = $parsedChild;
                }
            }
            if (count($nested) < 2) {
                $errors[] = 'filters';

                return null;
            }

            return new QueryFilter(null, null, 'or', null, $nested);
        }

        if (is_string($relation) && $relation !== '') {
            $relationMeta = $resource['relations'][$relation] ?? null;
            if (! is_array($relationMeta)) {
                $errors[] = 'relation';

                return null;
            }

            $nested = [];
            $children = $filter['filters'] ?? [];
            if (! is_array($children) || count($children) > QueryDefinition::MAX_FILTERS) {
                $errors[] = 'filters';

                return null;
            }
            foreach ($children as $child) {
                if (! is_array($child)) {
                    $errors[] = 'filters';

                    continue;
                }
                $parsedChild = $this->relatedFilter($child, $relationMeta, $errors);
                if ($parsedChild !== null) {
                    $nested[] = $parsedChild;
                }
            }

            if ($operator === 'exists' || $operator === 'is_null') {
                $value = $filter['value'] ?? ($operator === 'exists');
                if (! is_bool($value)) {
                    $errors[] = 'value';

                    return null;
                }
                if ($value === false && $nested !== []) {
                    $errors[] = 'filters';

                    return null;
                }

                return new QueryFilter(null, $relation, $operator, $value, $nested);
            }

            $errors[] = 'operator';

            return null;
        }

        if (! is_string($field) || $field === '') {
            $errors[] = 'field';

            return null;
        }

        return $this->fieldFilter($field, $operator, $filter['value'] ?? null, $resource['fields'] ?? [], $errors);
    }

    /**
     * @param  array<string, mixed>  $filter
     * @param  array<string, mixed>  $relation
     * @param  list<string>  $errors
     */
    private function relatedFilter(array $filter, array $relation, array &$errors): ?QueryFilter
    {
        if (isset($filter['relation'])) {
            $errors[] = 'relation';

            return null;
        }

        $field = $filter['field'] ?? null;
        $operator = $filter['operator'] ?? null;
        if (! is_string($field) || ! is_string($operator) || ! in_array($operator, ['equals', 'contains', 'in'], true)) {
            $errors[] = 'operator';

            return null;
        }

        return $this->fieldFilter($field, $operator, $filter['value'] ?? null, $relation['fields'] ?? [], $errors);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  list<string>  $errors
     */
    private function fieldFilter(string $field, string $operator, mixed $value, array $fields, array &$errors): ?QueryFilter
    {
        $meta = $fields[$field] ?? null;
        if (! is_array($meta) || ($meta['filterable'] ?? true) === false) {
            $errors[] = 'field';

            return null;
        }

        $type = (string) ($meta['type'] ?? 'string');
        if (! $this->valueMatches($operator, $type, $value)) {
            $errors[] = 'value';

            return null;
        }

        return new QueryFilter($field, null, $operator, $value);
    }

    private function valueMatches(string $operator, string $type, mixed $value): bool
    {
        if ($operator === 'is_null') {
            return is_bool($value);
        }

        if ($operator === 'in') {
            if (! is_array($value) || $value === [] || count($value) > 20) {
                return false;
            }

            foreach ($value as $item) {
                if (! $this->scalarMatches($type, $item)) {
                    return false;
                }
            }

            return true;
        }

        if ($operator === 'contains') {
            return $type === 'string' && is_string($value) && $this->shortText($value);
        }

        if ($operator === 'equals') {
            return $this->scalarMatches($type, $value);
        }

        return false;
    }

    private function scalarMatches(string $type, mixed $value): bool
    {
        return match ($type) {
            'string' => is_string($value) && $this->shortText($value),
            'boolean' => is_bool($value),
            'integer' => is_int($value) && $value >= 0 && $value <= 100,
            'date' => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1,
            default => false,
        };
    }

    private function shortText(string $value): bool
    {
        $trimmed = trim($value);

        return $trimmed !== '' && mb_strlen($trimmed) <= 120 && ! str_contains($value, "\0");
    }
}
