<?php

namespace Domain\Insights\Refinement;

/**
 * Compares two validated dashboard definitions by meaning.
 * Property order and formatting do not count as changes.
 */
final class DefinitionDiff
{
    /**
     * @return list<array<string, mixed>>|null Null when either side has no comparable definition.
     */
    public static function compare(mixed $previousDefinition, mixed $previousVisual, mixed $nextDefinition, mixed $nextVisual): ?array
    {
        if (! self::comparable($previousDefinition) || ! self::comparable($nextDefinition)) {
            return null;
        }

        return array_merge(
            self::stringDiff(self::visuals($previousDefinition, $previousVisual), self::visuals($nextDefinition, $nextVisual), 'visualization_changed', 'visualization_added', 'visualization_removed'),
            self::filterDiff(self::filters($previousDefinition), self::filters($nextDefinition)),
            self::stringDiff(self::metrics($previousDefinition), self::metrics($nextDefinition), 'metric_changed', 'metric_added', 'metric_removed'),
            self::stringDiff(self::groupings($previousDefinition), self::groupings($nextDefinition), 'grouping_changed', 'grouping_added', 'grouping_removed'),
            self::sortDiff(self::sorts($previousDefinition), self::sorts($nextDefinition)),
        );
    }

    private static function comparable(mixed $definition): bool
    {
        return self::queries($definition) !== [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function queries(mixed $definition): array
    {
        if (! is_array($definition)) {
            return [];
        }
        $source = [];
        if (isset($definition['queries']) && is_array($definition['queries'])) {
            foreach ($definition['queries'] as $query) {
                if (is_array($query)) {
                    $source[] = $query;
                }
            }
        } elseif (isset($definition['operation']) && is_string($definition['operation'])) {
            $source[] = $definition;
        }

        return $source;
    }

    /**
     * @return list<string>
     */
    private static function visuals(mixed $definition, mixed $layout): array
    {
        $components = null;
        if (is_array($layout) && is_array($layout['components'] ?? null)) {
            $components = $layout['components'];
        } elseif (is_array($definition) && is_array($definition['components'] ?? null)) {
            $components = $definition['components'];
        }
        if ($components === null) {
            return [];
        }
        $types = [];
        foreach ($components as $component) {
            if (is_array($component) && is_string($component['type'] ?? null) && $component['type'] !== '') {
                $types[] = $component['type'];
            }
        }

        return $types;
    }

    /**
     * @return list<string>
     */
    private static function metrics(mixed $definition): array
    {
        $metrics = [];
        foreach (self::queries($definition) as $query) {
            $measure = $query['measure'] ?? null;
            if (is_string($measure) && $measure !== '') {
                $metrics[] = $measure;
            }
        }

        return $metrics;
    }

    /**
     * @return list<string>
     */
    private static function groupings(mixed $definition): array
    {
        $groups = [];
        foreach (self::queries($definition) as $query) {
            $groupBy = $query['groupBy'] ?? null;
            if (is_string($groupBy) && $groupBy !== '') {
                $groups[] = $groupBy;
            }
        }

        return $groups;
    }

    /**
     * @return list<array{key: string, field: string, value: mixed, canonical: string}>
     */
    private static function filters(mixed $definition): array
    {
        $filters = [];
        foreach (self::queries($definition) as $query) {
            foreach (is_array($query['filters'] ?? null) ? $query['filters'] : [] as $filter) {
                if (! is_array($filter)) {
                    continue;
                }
                $normalized = self::canonicalize($filter);
                $field = is_string($filter['field'] ?? null)
                    ? $filter['field']
                    : (is_string($filter['relation'] ?? null) ? $filter['relation'] : (($filter['operator'] ?? null) === 'or' ? 'or' : 'filter'));
                $filters[] = [
                    'key' => $field,
                    'field' => $field,
                    'value' => $filter['value'] ?? $normalized,
                    'canonical' => json_encode($normalized) ?: '',
                ];
            }
        }

        return $filters;
    }

    /**
     * @return list<array{field: string, direction: string}>
     */
    private static function sorts(mixed $definition): array
    {
        $sorts = [];
        foreach (self::queries($definition) as $query) {
            foreach (is_array($query['sort'] ?? null) ? $query['sort'] : [] as $sort) {
                if (! is_array($sort) || ! is_string($sort['field'] ?? null) || $sort['field'] === '') {
                    continue;
                }
                $direction = is_string($sort['direction'] ?? null) ? strtolower($sort['direction']) : 'asc';
                $sorts[] = ['field' => $sort['field'], 'direction' => $direction];
            }
        }

        return $sorts;
    }

    /**
     * @param  list<string>  $before
     * @param  list<string>  $after
     * @return list<array<string, mixed>>
     */
    private static function stringDiff(array $before, array $after, string $changed, string $added, string $removed): array
    {
        $left = $before;
        $right = $after;
        foreach ($left as $index => $value) {
            $position = array_search($value, $right, true);
            if ($position !== false) {
                unset($left[$index], $right[$position]);
            }
        }
        $left = array_values($left);
        $right = array_values($right);
        $changes = [];
        $pairs = min(count($left), count($right));
        for ($index = 0; $index < $pairs; $index++) {
            $changes[] = ['type' => $changed, 'from' => $left[$index], 'to' => $right[$index]];
        }
        for ($index = $pairs; $index < count($right); $index++) {
            $changes[] = ['type' => $added, 'value' => $right[$index]];
        }
        for ($index = $pairs; $index < count($left); $index++) {
            $changes[] = ['type' => $removed, 'value' => $left[$index]];
        }

        return $changes;
    }

    /**
     * @param  list<array{key: string, field: string, value: mixed, canonical: string}>  $before
     * @param  list<array{key: string, field: string, value: mixed, canonical: string}>  $after
     * @return list<array<string, mixed>>
     */
    private static function filterDiff(array $before, array $after): array
    {
        $used = [];
        $unmatchedBefore = [];
        foreach ($before as $filter) {
            $match = null;
            foreach ($after as $index => $candidate) {
                if (isset($used[$index])) {
                    continue;
                }
                if ($candidate['key'] === $filter['key'] && $candidate['canonical'] === $filter['canonical']) {
                    $match = $index;
                    break;
                }
            }
            if ($match === null) {
                $unmatchedBefore[] = $filter;

                continue;
            }
            $used[$match] = true;
        }
        $unmatchedAfter = [];
        foreach ($after as $index => $candidate) {
            if (! isset($used[$index])) {
                $unmatchedAfter[] = $candidate;
            }
        }

        $changes = [];
        $consumed = [];
        foreach ($unmatchedBefore as $filter) {
            $match = null;
            foreach ($unmatchedAfter as $index => $candidate) {
                if (isset($consumed[$index])) {
                    continue;
                }
                if ($candidate['key'] === $filter['key']) {
                    $match = $index;
                    break;
                }
            }
            if ($match === null) {
                $changes[] = ['type' => 'filter_removed', 'field' => $filter['field'], 'value' => $filter['value']];

                continue;
            }
            $consumed[$match] = true;
            $changes[] = [
                'type' => 'filter_changed',
                'field' => $filter['field'],
                'from' => $filter['value'],
                'to' => $unmatchedAfter[$match]['value'],
            ];
        }
        foreach ($unmatchedAfter as $index => $candidate) {
            if (! isset($consumed[$index])) {
                $changes[] = ['type' => 'filter_added', 'field' => $candidate['field'], 'value' => $candidate['value']];
            }
        }

        return $changes;
    }

    /**
     * @param  list<array{field: string, direction: string}>  $before
     * @param  list<array{field: string, direction: string}>  $after
     * @return list<array<string, mixed>>
     */
    private static function sortDiff(array $before, array $after): array
    {
        $used = [];
        $unmatchedBefore = [];
        foreach ($before as $sort) {
            $match = null;
            foreach ($after as $index => $candidate) {
                if (isset($used[$index])) {
                    continue;
                }
                if ($candidate['field'] === $sort['field'] && $candidate['direction'] === $sort['direction']) {
                    $match = $index;
                    break;
                }
            }
            if ($match === null) {
                $unmatchedBefore[] = $sort;

                continue;
            }
            $used[$match] = true;
        }
        $unmatchedAfter = [];
        foreach ($after as $index => $candidate) {
            if (! isset($used[$index])) {
                $unmatchedAfter[] = $candidate;
            }
        }

        $changes = [];
        $consumed = [];
        foreach ($unmatchedBefore as $sort) {
            $match = null;
            foreach ($unmatchedAfter as $index => $candidate) {
                if (isset($consumed[$index])) {
                    continue;
                }
                if ($candidate['field'] === $sort['field']) {
                    $match = $index;
                    break;
                }
            }
            if ($match === null) {
                $changes[] = ['type' => 'sort_removed', 'field' => $sort['field'], 'value' => $sort['direction']];

                continue;
            }
            $consumed[$match] = true;
            $changes[] = [
                'type' => 'sort_changed',
                'field' => $sort['field'],
                'from' => $sort['direction'],
                'to' => $unmatchedAfter[$match]['direction'],
            ];
        }
        foreach ($unmatchedAfter as $index => $candidate) {
            if (! isset($consumed[$index])) {
                $changes[] = ['type' => 'sort_added', 'field' => $candidate['field'], 'value' => $candidate['direction']];
            }
        }

        return $changes;
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map(self::canonicalize(...), $value);
        }
        ksort($value);
        foreach ($value as $key => $item) {
            $value[$key] = self::canonicalize($item);
        }

        return $value;
    }
}
