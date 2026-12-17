<?php

namespace Domain\Insights\Intelligence;

/**
 * Revises a validated query from a short Dutch follow-up.
 * It does not call a model and it does not execute the query.
 */
final class FollowUpInterpreter
{
    /**
     * @param  array<string, mixed>  $query
     * @return array{query: array<string, mixed>, titleKey: string, titleParams: array<string, string>, presentation: string}|null
     */
    public function apply(string $question, array $query): ?array
    {
        $text = $this->normalize($question);
        if ($text === '') {
            return null;
        }

        if (preg_match('/^(?:alleen|filter)\s+(?:in|op|voor|uit)\s+(.+)$/iu', $text, $matches) === 1) {
            $place = $this->phrase($matches[1]);
            if ($place === null) {
                return null;
            }

            return $this->result($this->withLocation($query, $place), 'INSIGHTS_TITLE_LOCATION', ['name' => $place], 'full');
        }

        if (preg_match('/^(?:toon(?:\s+dit)?\s+als\s+(?:grafiek|staafdiagram)|als\s+(?:grafiek|staafdiagram)|maak\s+er\s+een\s+(?:grafiek|staafdiagram)\s+van|laat\s+dit\s+als\s+(?:een\s+)?staafdiagram\s+zien|show\s+this\s+as\s+a\s+(?:bar\s+)?chart)$/iu', $text) === 1) {
            return $this->result($this->asChart($query), 'INSIGHTS_TITLE_CHART', [], 'chart');
        }

        if (preg_match('/^(?:toon(?:\s+dit)?\s+als\s+tabel|als\s+tabel|toon\s+de\s+medewerkers)$/iu', $text) === 1) {
            return $this->result($this->asTable($query), 'INSIGHTS_TITLE_TABLE', [], 'table');
        }

        if (preg_match('/^(?:verdeel(?:\s+ze)?\s+per\s+(?:functie|rol)|per\s+(?:functie|rol)|group\s+by\s+role)$/iu', $text) === 1) {
            return $this->result($this->byRole($query), 'INSIGHTS_TITLE_ROLES', [], 'full');
        }

        if (preg_match('/^(?:alle\s+locaties|wis\s+(?:het\s+)?(?:locatie)?filter)$/iu', $text) === 1) {
            return $this->result($this->withoutLocation($query), 'INSIGHTS_TITLE_RESULTS', [], 'full');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $params
     * @return array{query: array<string, mixed>, titleKey: string, titleParams: array<string, string>, presentation: string}
     */
    private function result(array $query, string $titleKey, array $params, string $presentation): array
    {
        return [
            'query' => $query,
            'titleKey' => $titleKey,
            'titleParams' => $params,
            'presentation' => $presentation,
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function withLocation(array $query, string $place): array
    {
        $query['filters'] = $this->withoutRelation($query, 'location');
        $query['filters'][] = [
            'relation' => 'location',
            'operator' => 'exists',
            'value' => true,
            'filters' => [[
                'field' => 'name',
                'operator' => 'contains',
                'value' => $place,
            ]],
        ];
        $query['operation'] = 'search';
        $query['groupBy'] = null;
        $query['measure'] = 'employees';

        return $this->firstPage($query);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function withoutLocation(array $query): array
    {
        $query['filters'] = $this->withoutRelation($query, 'location');
        $query['operation'] = 'search';
        $query['groupBy'] = null;
        $query['measure'] = 'employees';

        return $this->firstPage($query);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function asChart(array $query): array
    {
        $query['operation'] = 'aggregate';
        $query['groupBy'] = 'location';
        $query['measure'] = ($query['measure'] ?? null) === 'skill_links' ? 'skill_links' : 'employees';

        return $this->firstPage($query);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function byRole(array $query): array
    {
        $query['operation'] = 'aggregate';
        $query['groupBy'] = 'role';
        $query['measure'] = 'employees';

        return $this->firstPage($query);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function asTable(array $query): array
    {
        $query['operation'] = 'search';
        $query['groupBy'] = null;
        $query['measure'] = 'employees';

        return $this->firstPage($query);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array<string, mixed>>
     */
    private function withoutRelation(array $query, string $relation): array
    {
        $filters = [];
        foreach ($query['filters'] ?? [] as $filter) {
            if (! is_array($filter) || ($filter['relation'] ?? null) === $relation) {
                continue;
            }
            $filters[] = $filter;
        }

        return $filters;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function firstPage(array $query): array
    {
        $pagination = is_array($query['pagination'] ?? null) ? $query['pagination'] : [];
        $perPage = $pagination['perPage'] ?? 25;
        $query['pagination'] = [
            'page' => 1,
            'perPage' => is_int($perPage) ? $perPage : 25,
        ];

        return $query;
    }

    private function phrase(string $raw): ?string
    {
        $phrase = trim($raw, " \t\n\r\0\x0B\"'");
        if ($phrase === '' || mb_strlen($phrase) > 80) {
            return null;
        }

        return $phrase;
    }

    private function normalize(string $question): string
    {
        $text = trim(str_replace(['’', '`'], "'", $question));
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return rtrim($text, ' ?.!');
    }
}
