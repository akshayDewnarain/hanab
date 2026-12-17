<?php

namespace Domain\Insights\Planning;

use Domain\Insights\InsightException;
use Domain\Insights\Intelligence\LanguageModel;
use Domain\Insights\Intelligence\ModelProviderException;
use Domain\Insights\Observability\PlanRepairReport;
use Domain\Insights\Semantic\SemanticRegistry;

/**
 * Asks the language model for a DashboardPlan. The model sees capabilities, not employee rows.
 * One invalid reply may be repaired. Transport failures return null so the caller can fall back.
 */
final class DashboardPlanner
{
    public const TEMPLATE_VERSION = 'dashboard-plan-3';

    private const INSTRUCTION = <<<'TEXT'
You compose one dashboard plan from the registered capabilities. Reply with JSON only, without Markdown.
Do not write SQL. Do not calculate counts. Do not invent employees, fields, component types, or dataset values.
The application executes every query and fills every dataset after validation.
Combine the registry and the component catalog freely. Several components may read one named query. Each component reads exactly one named query.
Order components from top to bottom. span is an integer from 1 to 12 on a 12-column grid.
Titles are short plain text. Do not use HTML.
Component type is only kpi, bar, pie, or table. Dataset is only summary, employees, by_location, or groups.
A kpi reads summary. A table reads employees for search or count, or groups or by_location when those paths exist. A bar or a pie reads by_location or groups and maps label to value. A pie may set "donut": true for a ring. Do not use line, area, or scatter: this registry has no time axis and no second numeric measure.
groups exists only when operation is aggregate. employees exists for search and count.
operation is count, search, or aggregate. groupBy is only legal on operation aggregate, and only location or role. Do not put groupBy on operation count. Do not invent a groupBy such as skill, certificate, or category.
measure is employees or skill_links. skill_links counts skill assignments and is grouped by location or role, not by skill name.
Include an is_active equals true filter unless the question asks for inactive employees.
Allowed filter operators are equals, contains, in, exists, and is_null. Filters in one query combine with AND, except an or filter whose children are alternatives.
A person with no certificates is {"relation":"certificates","operator":"exists","value":false} with no nested filters. A person with no skills uses relation skills the same way. Do not filter a field named certificates or skills, and do not use is_empty.
People without certificates and people without skills are different queries. One table reads one query. A table of either group uses one search query with an or filter containing both absence filters.
Every component needs an id of lowercase letters, digits, and hyphens, a plain title, one query, one dataset, and an integer span. A table also needs columns, for example [{"key":"name","label":"Naam"},{"key":"role","label":"Rol"},{"key":"location","label":"Locatie"}].
A comparison of employee counts across locations is operation aggregate, groupBy location, measure employees, the active filter, a kpi on summary, and a bar on by_location.
Comparing active employees per location uses that same plan.
An employee overview without a comparison is operation search, groupBy null, and a table on employees.
If the question needs a ranking of skill names, a certificate category, or any other dimension that is not in the registry, reply {"status":"unavailable"}.
If a required name or place is missing, reply {"status":"ambiguous","choices":["INSIGHTS_EXAMPLE_SKILL"]}.
If the question is outside the registry, reply {"status":"unsupported"}.
When a current plan is present, revise that plan. Leave queries unchanged when the follow-up only changes order, titles, spans, or the chart type.
When errors are present, correct only those errors. Do not add a metric, drop a requested filter, or switch to a field that was not asked for.
Count example: {"title":"Results","queries":{"people":{"schemaVersion":1,"resource":"employee","operation":"count","filters":[{"field":"is_active","operator":"equals","value":true}],"fields":["first_name","last_name"],"sort":[],"pagination":{"page":1,"perPage":25},"groupBy":null,"measure":"employees"}},"components":[{"id":"total","type":"kpi","title":"Employees","query":"people","dataset":"summary","span":4}]}
Location comparison example: {"title":"Medewerkers per locatie","queries":{"people":{"schemaVersion":1,"resource":"employee","operation":"aggregate","filters":[{"field":"is_active","operator":"equals","value":true}],"fields":["first_name","last_name"],"sort":[],"pagination":{"page":1,"perPage":25},"groupBy":"location","measure":"employees"}},"components":[{"id":"total","type":"kpi","title":"Medewerkers","query":"people","dataset":"summary","span":4},{"id":"locations","type":"bar","title":"Per locatie","query":"people","dataset":"by_location","span":8}]}
Allowed choice values: INSIGHTS_EXAMPLE_SKILL, INSIGHTS_EXAMPLE_CERTIFICATE, INSIGHTS_EXAMPLE_DISTRIBUTION, INSIGHTS_EXAMPLE_MISSING, INSIGHTS_EXAMPLE_LOCATIONS.
TEXT;

    private const CHOICES = [
        'INSIGHTS_EXAMPLE_SKILL',
        'INSIGHTS_EXAMPLE_CERTIFICATE',
        'INSIGHTS_EXAMPLE_DISTRIBUTION',
        'INSIGHTS_EXAMPLE_MISSING',
        'INSIGHTS_EXAMPLE_LOCATIONS',
    ];

    public function __construct(
        private LanguageModel $model,
        private SemanticRegistry $registry,
        private ComponentCatalog $catalog,
        private DashboardPlanValidator $plans,
        private PlanRepairReport $repairs,
    ) {}

    public function enabled(): bool
    {
        return (bool) config('insights.model.enabled');
    }

    /**
     * @param  array<string, mixed>|null  $current
     * @return DashboardPlan|array<string, mixed>|null
     */
    public function plan(string $question, ?array $current): DashboardPlan|array|null
    {
        $this->repairs->reset();
        $repairs = filter_var(config('insights.plan_repair', true), FILTER_VALIDATE_BOOL) ? 1 : 0;
        $errors = [];
        $previous = null;
        $repairMs = null;

        for ($attempt = 0; $attempt <= $repairs; $attempt++) {
            $started = $attempt > 0 ? hrtime(true) : null;
            try {
                $raw = $this->model->complete([
                    'instruction' => self::INSTRUCTION,
                    'registry' => $this->registry->describe(),
                    'catalog' => $this->catalog->describe(),
                    'question' => $question,
                    'plan' => $current,
                    'errors' => $errors,
                    'previous' => $previous,
                ]);
            } catch (ModelProviderException) {
                if ($attempt > 0) {
                    $this->repairs->finish(true, false, $errors, $this->elapsed($started));
                }

                return ['status' => 'provider_error'];
            } catch (\Throwable) {
                return null;
            }

            if (! is_string($raw) || trim($raw) === '') {
                return null;
            }

            $decoded = $this->decode($raw);
            if (is_array($decoded)) {
                $decoded = $this->adapt($decoded, $question);
            }
            if ($attempt > 0) {
                $repairMs = $this->elapsed($started);
            }
            if ($decoded === null) {
                $errors = ['json'];
                $previous = mb_substr($raw, 0, 500);
                if ($attempt === $repairs) {
                    $this->repairs->finish($repairs > 0, false, $errors, $repairMs);

                    return ['status' => 'invalid', 'errors' => $errors];
                }

                continue;
            }

            $status = $decoded['status'] ?? null;
            if (in_array($status, ['ambiguous', 'unavailable', 'unsupported'], true)) {
                if ($attempt > 0) {
                    $this->repairs->finish(true, false, $errors, $repairMs);
                }
                if ($status === 'ambiguous') {
                    return [
                        'status' => 'ambiguous',
                        'choices' => $this->choices($decoded['choices'] ?? []),
                    ];
                }

                return ['status' => $status];
            }

            try {
                $plan = $this->plans->validate($decoded);
                if ($attempt > 0) {
                    $this->repairs->finish(true, true, $errors, $repairMs);
                }

                return $plan;
            } catch (InsightException $exception) {
                $errors = $exception->errors;
                $previous = $decoded;
                if ($attempt === $repairs) {
                    $this->repairs->finish($repairs > 0, false, $errors, $repairMs);

                    return ['status' => 'invalid', 'errors' => $errors];
                }
            }
        }

        return ['status' => 'invalid', 'errors' => ['plan']];
    }

    /**
     * Maps common model wording onto the query contract. The validator still rejects anything else.
     *
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    private function adapt(array $decoded, string $question): array
    {
        if (isset($decoded['status']) || ! is_array($decoded['queries'] ?? null)) {
            return $decoded;
        }
        if (! isset($decoded['schemaVersion'])) {
            $decoded['schemaVersion'] = 1;
        }
        if (! is_string($decoded['title'] ?? null) || trim($decoded['title']) === '') {
            $decoded['title'] = 'Resultaten';
        }

        foreach ($decoded['queries'] as $name => $query) {
            if (! is_array($query)) {
                continue;
            }
            if (! is_int($query['schemaVersion'] ?? null)) {
                $query['schemaVersion'] = 1;
            }
            $query['resource'] ??= 'employee';
            $query['measure'] ??= 'employees';
            $query['fields'] ??= ['first_name', 'last_name'];
            $query['pagination'] ??= ['page' => 1, 'perPage' => 25];
            $query['sort'] = $this->adaptSort($query['sort'] ?? []);
            $groupBy = $this->groupBy($query['groupBy'] ?? null);
            $operation = is_string($query['operation'] ?? null) ? strtolower(trim($query['operation'])) : null;
            if (in_array($operation, ['group', 'compare', 'comparison', 'distribution', 'breakdown', 'grouped'], true)) {
                $operation = 'aggregate';
            }
            if (in_array($groupBy, ['location', 'role'], true) && $operation !== 'aggregate') {
                $operation = 'aggregate';
            }
            $query['operation'] = $operation ?? 'count';
            $query['groupBy'] = $groupBy;
            if (is_array($query['filters'] ?? null)) {
                $query['filters'] = $this->adaptFilters($query['filters']);
            }
            $decoded['queries'][$name] = $query;
        }

        if (! is_array($decoded['components'] ?? null)) {
            return $decoded;
        }

        $used = [];
        $index = 1;
        foreach ($decoded['components'] as $position => $component) {
            if (! is_array($component)) {
                continue;
            }
            $id = $component['id'] ?? null;
            if (! is_string($id) || preg_match('/^[a-z][a-z0-9-]{0,40}$/', $id) !== 1 || isset($used[$id])) {
                do {
                    $id = 'part-'.$index;
                    $index++;
                } while (isset($used[$id]));
                $component['id'] = $id;
            }
            $used[$id] = true;
            $requested = is_string($component['type'] ?? null) ? strtolower(str_replace([' ', '-', '_'], '', $component['type'])) : '';
            $component['type'] = $this->componentType($component['type'] ?? null);
            if (in_array($requested, ['donut', 'doughnut', 'ring', 'donutchart'], true)) {
                $component['donut'] = true;
            } elseif (($component['donut'] ?? false) !== true) {
                unset($component['donut']);
            }
            if (! is_string($component['title'] ?? null) || trim($component['title']) === '') {
                $component['title'] = 'Resultaat';
            }
            $type = is_string($component['type']) ? $component['type'] : '';
            if (! is_int($component['span'] ?? null)) {
                $span = $component['span'] ?? null;
                $component['span'] = is_numeric($span)
                    ? max(1, min(12, (int) $span))
                    : ($type === 'kpi' ? 6 : 12);
            }
            $component['dataset'] = $this->dataset($component['dataset'] ?? null, $type);
            $queryName = $component['query'] ?? null;
            $operation = is_string($queryName) && is_array($decoded['queries'][$queryName] ?? null)
                ? ($decoded['queries'][$queryName]['operation'] ?? null)
                : null;
            if ($type === 'table' && $operation === 'aggregate' && ($component['dataset'] ?? null) === 'employees') {
                $component['dataset'] = 'groups';
            }
            if ($type === 'table' && ! is_array($component['columns'] ?? null)) {
                $dataset = $component['dataset'] ?? 'employees';
                $component['columns'] = in_array($dataset, ['groups', 'by_location'], true)
                    ? [['key' => 'label', 'label' => 'Label'], ['key' => 'value', 'label' => 'Waarde']]
                    : [
                        ['key' => 'name', 'label' => 'Naam'],
                        ['key' => 'role', 'label' => 'Rol'],
                        ['key' => 'location', 'label' => 'Locatie'],
                        ['key' => 'skills', 'label' => 'Vaardigheden'],
                    ];
                $component['select'] ??= ['action' => 'openDetail', 'idKey' => 'id'];
            }

            $decoded['components'][$position] = $component;
        }

        return $this->shapeComparison($decoded, $question);
    }

    /**
     * A location comparison is an aggregate the engine can run. This does not invent a new metric.
     *
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    private function shapeComparison(array $decoded, string $question): array
    {
        $skills = preg_match('/vaardigheid|skill/iu', $question) === 1;
        $location = preg_match('/tussen(?:\s+verschillende)?\s+locaties|per\s+(?:werk)?locatie|by\s+location|across\s+locations/iu', $question) === 1;
        if (! $location || ! is_array($decoded['queries'] ?? null) || count($decoded['queries']) !== 1) {
            return $decoded;
        }
        $name = array_key_first($decoded['queries']);
        $query = $decoded['queries'][$name] ?? null;
        if (! is_string($name) || ! is_array($query)) {
            return $decoded;
        }
        $query['operation'] = 'aggregate';
        $query['groupBy'] = 'location';
        if ($skills && preg_match('/medewerker|collega|employee|people/iu', $question) !== 1) {
            $query['measure'] = 'skill_links';
        } elseif (! $skills) {
            $query['measure'] = 'employees';
        }
        $filters = is_array($query['filters'] ?? null) ? $query['filters'] : [];
        if (! $this->hasActiveFilter($filters) && preg_match('/inactief|inactive/iu', $question) !== 1) {
            $filters[] = ['field' => 'is_active', 'operator' => 'equals', 'value' => true];
        }
        $query['filters'] = $filters;
        $decoded['queries'][$name] = $query;

        $hasBreakdown = false;
        foreach ($decoded['components'] as $component) {
            if (! is_array($component)) {
                continue;
            }
            $type = $component['type'] ?? null;
            $dataset = $component['dataset'] ?? null;
            if (in_array($type, ['bar', 'pie'], true) || ($type === 'table' && in_array($dataset, ['groups', 'by_location'], true))) {
                $hasBreakdown = true;
            }
        }
        $ids = [];
        foreach ($decoded['components'] as $component) {
            if (is_array($component) && is_string($component['id'] ?? null)) {
                $ids[$component['id']] = true;
            }
        }
        if (! $hasBreakdown && count($decoded['components']) < 8) {
            $decoded['components'][] = [
                'id' => isset($ids['locations']) ? 'locations-chart' : 'locations',
                'type' => 'bar',
                'title' => 'Per locatie',
                'query' => $name,
                'dataset' => 'by_location',
                'span' => 8,
            ];
        }

        return $decoded;
    }

    /**
     * @param  list<mixed>  $filters
     */
    private function hasActiveFilter(array $filters): bool
    {
        foreach ($filters as $filter) {
            if (is_array($filter) && ($filter['field'] ?? null) === 'is_active') {
                return true;
            }
        }

        return false;
    }

    private function groupBy(mixed $value): mixed
    {
        if (is_array($value)) {
            $value = array_is_list($value) ? ($value[0] ?? null) : ($value['field'] ?? $value['name'] ?? null);
            if (is_array($value)) {
                $value = $value['field'] ?? $value['name'] ?? null;
            }
        }
        if (! is_string($value)) {
            return null;
        }
        $value = strtolower(trim($value));
        if ($value === '' || $value === 'null' || $value === 'none') {
            return null;
        }

        return match ($value) {
            'location', 'locations', 'locatie', 'locaties', 'werklocatie', 'werklocaties' => 'location',
            'role', 'roles', 'rol', 'rollen', 'functie', 'functies' => 'role',
            default => $value,
        };
    }

    private function componentType(mixed $type): mixed
    {
        if (! is_string($type)) {
            return $type;
        }
        $normalized = strtolower(str_replace([' ', '-', '_'], '', $type));

        return match ($normalized) {
            'kpi', 'stat', 'statistic', 'number', 'metric', 'card' => 'kpi',
            'bar', 'chart', 'barchart', 'column', 'columnchart', 'staafdiagram' => 'bar',
            'pie', 'piechart', 'taart', 'taartdiagram' => 'pie',
            'donut', 'doughnut', 'ring', 'donutchart' => 'pie',
            'table', 'list', 'grid' => 'table',
            default => $type,
        };
    }

    private function dataset(mixed $dataset, string $type): mixed
    {
        if (! is_string($dataset) || trim($dataset) === '') {
            return match ($type) {
                'kpi' => 'summary',
                'bar', 'pie' => 'by_location',
                'table' => 'employees',
                default => $dataset,
            };
        }
        $normalized = strtolower(str_replace(['-', ' '], '_', trim($dataset)));
        $normalized = match ($normalized) {
            'location', 'locations', 'by_location', 'bylocation', 'per_location' => 'by_location',
            'group', 'groups', 'grouped' => 'groups',
            'employee', 'employees', 'people', 'rows' => 'employees',
            'summary', 'total', 'count', 'scalar' => 'summary',
            default => $normalized,
        };
        if ($type === 'kpi') {
            return 'summary';
        }
        if (in_array($type, ['bar', 'pie'], true) && ! in_array($normalized, ['by_location', 'groups'], true)) {
            return 'by_location';
        }
        if ($type === 'table' && $normalized === 'summary') {
            return 'employees';
        }

        return $normalized;
    }

    /**
     * @return list<array{field: string, direction: string}>
     */
    private function adaptSort(mixed $sort): array
    {
        if (! is_array($sort)) {
            return [];
        }

        $sortable = ['first_name', 'last_name', 'employee_number', 'start_date'];
        $adapted = [];
        foreach ($sort as $item) {
            $field = is_array($item) ? ($item['field'] ?? null) : null;
            $direction = is_array($item) ? strtolower((string) ($item['direction'] ?? '')) : '';
            if (is_string($field) && in_array($field, $sortable, true) && in_array($direction, ['asc', 'desc'], true)) {
                $adapted[] = ['field' => $field, 'direction' => $direction];
            }
        }

        return $adapted;
    }

    /**
     * @param  list<mixed>  $filters
     * @return list<mixed>
     */
    private function adaptFilters(array $filters): array
    {
        $adapted = [];
        foreach ($filters as $filter) {
            if (! is_array($filter)) {
                $adapted[] = $filter;

                continue;
            }
            if (isset($filter['or']) && is_array($filter['or']) && ! isset($filter['operator'])) {
                $filter = ['operator' => 'or', 'filters' => $filter['or']];
            }
            if (($filter['operator'] ?? null) === 'or' && ! isset($filter['filters']) && is_array($filter['value'] ?? null)) {
                $filter['filters'] = $filter['value'];
                unset($filter['value']);
            }

            if (is_string($filter['relation'] ?? null) && ($filter['operator'] ?? null) === 'exists') {
                $filter['value'] = $this->boolean($filter['value'] ?? true);
                if ($filter['value'] === false) {
                    unset($filter['filters']);
                }
            }

            $field = $filter['field'] ?? null;
            $operator = is_string($filter['operator'] ?? null) ? strtolower($filter['operator']) : null;
            if (
                is_string($field)
                && in_array($field, ['skills', 'certificates', 'role', 'location'], true)
                && in_array($operator, ['is_empty', 'empty', 'missing', 'not_exists', 'none'], true)
            ) {
                $filter = ['relation' => $field, 'operator' => 'exists', 'value' => false];
            } elseif (($filter['operator'] ?? null) === 'or' && is_array($filter['filters'] ?? null)) {
                $filter['filters'] = $this->adaptFilters($filter['filters']);
            }

            $adapted[] = $filter;
        }

        return $adapted;
    }

    private function boolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return ! in_array($value, [false, 0, '0', 'false', 'no'], true);
    }

    private function elapsed(?int $started): ?int
    {
        if ($started === null) {
            return null;
        }

        return max(0, (int) ((hrtime(true) - $started) / 1_000_000));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decode(string $raw): ?array
    {
        $text = trim($raw);
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text) ?? $text;
        $decoded = json_decode(trim($text), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return list<string>
     */
    private function choices(mixed $choices): array
    {
        if (! is_array($choices)) {
            return self::CHOICES;
        }
        $allowed = [];
        foreach ($choices as $choice) {
            if (is_string($choice) && in_array($choice, self::CHOICES, true)) {
                $allowed[] = $choice;
            }
        }

        return $allowed === [] ? self::CHOICES : array_values(array_unique($allowed));
    }
}
