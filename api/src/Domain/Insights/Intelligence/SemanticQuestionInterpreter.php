<?php

namespace Domain\Insights\Intelligence;

use Domain\Insights\Semantic\SemanticRegistry;

/**
 * Maps a freely phrased workforce question onto a QueryDefinition using the
 * semantic registry. It does not require a fixed sentence and it does not
 * call a model or read employee rows.
 */
final class SemanticQuestionInterpreter
{
    public function __construct(private SemanticRegistry $registry) {}

    /**
     * @return array<string, mixed>|null
     */
    public function interpret(string $question): ?array
    {
        $text = $this->normalize($question);
        if ($text === '' || $this->asksForHiddenData($text)) {
            return null;
        }

        if ($this->asksForMissingData($text)) {
            return ['unavailable' => true];
        }

        $skill = $this->tailAfter($text, $this->relationSynonyms('skills'));
        $certificate = $this->tailAfter($text, $this->relationSynonyms('certificates'));
        $place = $this->place($text);
        $workforce = $this->mentionsWorkforce($text);
        $distribution = $this->matches($text, '/verdeling|verdeel|distribution|distributed|breakdown|compare|vergelijk/iu');
        $perLocation = $this->matches($text, '/per\s+(?:werk)?locatie|by\s+location|across\s+locations|tussen(?:\s+verschillende|\s+twee)?\s+locaties/iu');

        if ($this->mentions($text, 'certificates') && $this->matches($text, '/per\s+categor/iu')) {
            return ['unavailable' => true];
        }

        if (
            ! $perLocation
            && $this->mentions($text, 'skills')
            && $this->matches($text, '/(?:meest(?:e)?\s+voor|most\s+common|het\s+vaakst|komen\s+het\s+meest)/iu')
        ) {
            return ['unavailable' => true];
        }

        if (($distribution || $perLocation) && $this->mentions($text, 'skills') && $skill === null) {
            return $this->ready('aggregate', [], 'INSIGHTS_TITLE_DISTRIBUTION', [], 'location', 'skill_links');
        }

        if (($distribution || $perLocation) && $skill === null && $certificate === null && $place === null) {
            return $this->ready('aggregate', [], 'INSIGHTS_TITLE_LOCATIONS', [], 'location');
        }

        if ($this->matches($text, '/(?:^|\s)(?:geen|zonder|without|no)(?=\s|$)/iu') && $this->mentions($text, 'certificates') && $certificate === null) {
            return $this->ready('search', [[
                'relation' => 'certificates',
                'operator' => 'exists',
                'value' => false,
            ]], 'INSIGHTS_TITLE_MISSING');
        }

        if ($this->mentions($text, 'skills') && $skill === null && ! $distribution) {
            return $this->ambiguous();
        }

        if ($this->mentions($text, 'certificates') && $certificate === null && ! $distribution) {
            return $this->ambiguous();
        }

        if ($skill !== null) {
            $operation = $this->isCount($text) ? 'count' : 'search';
            $filters = [[
                'relation' => 'skills',
                'operator' => 'exists',
                'value' => true,
                'filters' => [[
                    'field' => 'name',
                    'operator' => 'contains',
                    'value' => $skill,
                ]],
            ]];
            if ($place !== null) {
                $filters[] = $this->locationFilter($place);
            }

            return $this->ready($operation, $filters, 'INSIGHTS_TITLE_SKILL', ['name' => $skill]);
        }

        if ($certificate !== null) {
            return $this->ready($this->isCount($text) ? 'count' : 'search', [[
                'relation' => 'certificates',
                'operator' => 'exists',
                'value' => true,
                'filters' => [[
                    'field' => 'name',
                    'operator' => 'contains',
                    'value' => $certificate,
                ]],
            ]], 'INSIGHTS_TITLE_CERTIFICATE', ['name' => $certificate]);
        }

        if ($this->bareQualifier($text) !== null) {
            return $this->ambiguous();
        }

        if ($place !== null && $workforce) {
            return $this->ready('search', [$this->locationFilter($place)], 'INSIGHTS_TITLE_LOCATION', ['name' => $place]);
        }

        if ($workforce && $this->wantsDirectory($text)) {
            return $this->ready($this->isCount($text) ? 'count' : 'search', [], 'INSIGHTS_TITLE_DIRECTORY');
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $filters
     * @param  array<string, string>  $params
     * @return array<string, mixed>
     */
    private function ready(string $operation, array $filters, string $titleKey, array $params = [], ?string $groupBy = null, string $measure = 'employees'): array
    {
        $filters[] = [
            'field' => 'is_active',
            'operator' => 'equals',
            'value' => true,
        ];

        return [
            'query' => [
                'schemaVersion' => 1,
                'resource' => 'employee',
                'operation' => $operation,
                'filters' => $filters,
                'fields' => ['first_name', 'last_name', 'role', 'location', 'skills'],
                'sort' => [['field' => 'last_name', 'direction' => 'asc']],
                'pagination' => ['page' => 1, 'perPage' => 25],
                'groupBy' => $groupBy,
                'measure' => $measure,
            ],
            'titleKey' => $titleKey,
            'titleParams' => $params,
        ];
    }

    /**
     * @return array{ambiguous: true, choices: list<string>}
     */
    private function ambiguous(): array
    {
        return [
            'ambiguous' => true,
            'choices' => [
                'INSIGHTS_EXAMPLE_SKILL',
                'INSIGHTS_EXAMPLE_CERTIFICATE',
                'INSIGHTS_EXAMPLE_MISSING',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function locationFilter(string $place): array
    {
        return [
            'relation' => 'location',
            'operator' => 'exists',
            'value' => true,
            'filters' => [[
                'field' => 'name',
                'operator' => 'contains',
                'value' => $place,
            ]],
        ];
    }

    /**
     * @return list<string>
     */
    private function relationSynonyms(string $relation): array
    {
        $synonyms = $this->registry->resource('employee')['relations'][$relation]['synonyms'] ?? [];

        return array_values(array_filter($synonyms, 'is_string'));
    }

    private function mentions(string $text, string $relation): bool
    {
        return $this->hasWord($text, $this->relationSynonyms($relation));
    }

    private function mentionsWorkforce(string $text): bool
    {
        return $this->hasWord($text, array_merge($this->registry->synonyms('employee'), [
            'iedereen',
            'everyone',
            'everybody',
        ])) || $this->matches($text, '/wie\s+werken|who\s+works|who\s+work|medewerkersoverzicht|collegaoverzicht/iu');
    }

    private function wantsDirectory(string $text): bool
    {
        return $this->matches($text, '/overzicht|overview|toon|laat|show|list|alle|all|iedereen|everyone|welke|which|wie\s+werken|who\s+works|in\s+dienst|medewerkersoverzicht/iu');
    }

    private function isCount(string $text): bool
    {
        return $this->matches($text, '/hoeveel|how\s+many|aantal|number\s+of/iu');
    }

    private function asksForHiddenData(string $text): bool
    {
        return $this->matches($text, '/geboortedatum|date\s+of\s+birth|geboorte|salaris|salary|burger\s*service|wachtwoord|password/iu');
    }

    private function asksForMissingData(string $text): bool
    {
        return $this->matches($text, '/verloop|verlopen|verloopt|expir|binnen\s+\d+\s+dag/iu');
    }

    /**
     * @param  list<string>  $words
     */
    private function tailAfter(string $text, array $words): ?string
    {
        $parts = $this->longest($words);
        if ($parts === []) {
            return null;
        }
        $pattern = '/(?:^|\s)(?:'.implode('|', array_map(static fn (string $word): string => preg_quote($word, '/'), $parts)).')\s+(.+)$/iu';
        if (preg_match($pattern, $text, $matches) !== 1) {
            return null;
        }

        return $this->cleanValue($matches[1]);
    }

    private function cleanValue(string $value): ?string
    {
        $value = trim($value);
        $value = preg_replace('/^(?:de|het|een|the|a|an|van|of|met|with|called|genaamd|named)\s+/iu', '', $value) ?? $value;
        $value = preg_replace('/\s+(?:per\s+(?:werk)?locatie|by\s+location|per\s+functie|per\s+rol)$/iu', '', $value) ?? $value;
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($value === '' || $this->matches($value, '/^(?:per\s+(?:werk)?locatie|by\s+location|locaties|locations)$/iu')) {
            return null;
        }
        if (mb_strlen($value) > 120) {
            return null;
        }

        return $value;
    }

    private function place(string $text): ?string
    {
        if (preg_match('/(?:^|\s)(?:in|op|te|uit|at|from)\s+([\p{L}][\p{L}\-]{1,40})/iu', $text, $matches) !== 1) {
            return null;
        }
        $place = $matches[1];
        if (in_array(mb_strtolower($place), ['dienst', 'hanab', 'het', 'de', 'the', 'service'], true)) {
            return null;
        }

        return $place;
    }

    private function bareQualifier(string $text): ?string
    {
        if ($this->mentions($text, 'skills') || $this->mentions($text, 'certificates')) {
            return null;
        }
        if (preg_match('/(?:^|\s)(?:hebben|heeft|has|have|met|with)\s+([\p{L}0-9][\p{L}0-9\-]{1,40})$/iu', $text, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    /**
     * @param  list<string>  $words
     */
    private function hasWord(string $text, array $words): bool
    {
        foreach ($this->longest($words) as $word) {
            if (preg_match('/(?:^|\s)'.preg_quote($word, '/').'(?=\s|[[:punct:]]|$)/iu', $text) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $words
     * @return list<string>
     */
    private function longest(array $words): array
    {
        $words = array_values(array_unique($words));
        usort($words, static fn (string $left, string $right): int => mb_strlen($right) <=> mb_strlen($left));

        return $words;
    }

    private function matches(string $text, string $pattern): bool
    {
        return preg_match($pattern, $text) === 1;
    }

    private function normalize(string $question): string
    {
        $text = trim($question);
        $text = str_replace(['’', '`'], "'", $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return rtrim($text, ' ?.!');
    }
}
