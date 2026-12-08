<?php

namespace Domain\Insights\Intelligence;

use Domain\Insights\Semantic\SemanticRegistry;

/**
 * Recognizes a fixed set of Dutch workforce questions and emits a QueryDefinition payload.
 * It does not calculate results and it does not see employee rows.
 */
final class DutchQuestionInterpreter
{
    public function __construct(private SemanticRegistry $registry) {}

    /**
     * @return array{query: array<string, mixed>, titleKey: string, titleParams: array<string, string>}|null
     */
    public function interpret(string $question): ?array
    {
        $text = $this->normalize($question);
        if ($text === '') {
            return null;
        }

        $subjects = $this->alternatives($this->registry->synonyms('employee'));
        $skills = $this->alternatives($this->registry->resource('employee')['relations']['skills']['synonyms'] ?? []);
        $certificates = $this->alternatives($this->registry->resource('employee')['relations']['certificates']['synonyms'] ?? []);

        $who = '(?:welke|welk)\s+(?:'.$subjects.')';
        $have = '(?:hebben|heeft|beschikken\s+over|met)';

        if (preg_match('/^(?:toon\s+)?'.$who.'\s+'.$have.'\s+(?:de\s+|het\s+)?(?:'.$skills.')\s+(.+)$/iu', $text, $matches) === 1) {
            return $this->skillSearch($matches[1]);
        }

        if (preg_match('/^hoeveel\s+(?:'.$subjects.')\s+'.$have.'\s+(?:de\s+|het\s+|een\s+)?(?:'.$skills.')\s+(.+)$/iu', $text, $matches) === 1) {
            $query = $this->skillSearch($matches[1]);
            if ($query === null) {
                return null;
            }
            $query['query']['operation'] = 'count';

            return $query;
        }

        if (preg_match('/^hoeveel\s+(?:'.$subjects.')\s+'.$have.'\s+(?:de\s+|het\s+|een\s+)?(?:'.$certificates.')\s+(.+)$/iu', $text, $matches) === 1) {
            $name = $this->phrase($matches[1]);
            if ($name === null) {
                return null;
            }

            return [
                'query' => $this->query('count', [[
                    'relation' => 'certificates',
                    'operator' => 'exists',
                    'value' => true,
                    'filters' => [[
                        'field' => 'name',
                        'operator' => 'contains',
                        'value' => $name,
                    ]],
                ]]),
                'titleKey' => 'INSIGHTS_TITLE_CERTIFICATE',
                'titleParams' => ['name' => $name],
            ];
        }

        if (preg_match('/^'.$who.'\s+hebben\s+(?:nog\s+)?geen\s+(?:geregistreerde\s+)?(?:'.$certificates.')$/iu', $text) === 1) {
            return [
                'query' => $this->query('search', [[
                    'relation' => 'certificates',
                    'operator' => 'exists',
                    'value' => false,
                ]]),
                'titleKey' => 'INSIGHTS_TITLE_MISSING',
                'titleParams' => [],
            ];
        }

        if (preg_match('/^(?:toon\s+)?(?:de\s+)?verdeling\s+van\s+(?:'.$skills.')\s+per\s+(?:werk)?locatie$/iu', $text) === 1) {
            return [
                'query' => $this->query('aggregate', [], 'location', 'skill_links'),
                'titleKey' => 'INSIGHTS_TITLE_DISTRIBUTION',
                'titleParams' => [],
            ];
        }

        if (preg_match('/^vergelijk\s+het\s+aantal\s+(?:'.$subjects.')\s+tussen(?:\s+verschillende)?\s+locaties$/iu', $text) === 1) {
            return [
                'query' => $this->query('aggregate', [], 'location', 'employees'),
                'titleKey' => 'INSIGHTS_TITLE_LOCATIONS',
                'titleParams' => [],
            ];
        }

        $someone = '(?:'.$who.'|hoeveel\s+(?:'.$subjects.'))';
        if (preg_match('/^'.$someone.'\s+'.$have.'\s+(?:de\s+|het\s+|een\s+)?(?:'.$skills.')$/iu', $text) === 1) {
            return $this->ambiguous();
        }

        if (preg_match('/^'.$someone.'\s+'.$have.'\s+(?:de\s+|het\s+|een\s+)?(?:'.$certificates.')$/iu', $text) === 1) {
            return $this->ambiguous();
        }

        return null;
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
     * @return array{query: array<string, mixed>, titleKey: string, titleParams: array<string, string>}|null
     */
    private function skillSearch(string $raw): ?array
    {
        $name = $this->phrase($raw);
        if ($name === null) {
            return null;
        }

        return [
            'query' => $this->query('search', [[
                'relation' => 'skills',
                'operator' => 'exists',
                'value' => true,
                'filters' => [[
                    'field' => 'name',
                    'operator' => 'contains',
                    'value' => $name,
                ]],
            ]]),
            'titleKey' => 'INSIGHTS_TITLE_SKILL',
            'titleParams' => ['name' => $name],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    private function query(string $operation, array $filters, ?string $groupBy = null, string $measure = 'employees'): array
    {
        $filters[] = [
            'field' => 'is_active',
            'operator' => 'equals',
            'value' => true,
        ];

        return [
            'schemaVersion' => 1,
            'resource' => 'employee',
            'operation' => $operation,
            'filters' => $filters,
            'fields' => ['first_name', 'last_name', 'role', 'location', 'skills'],
            'sort' => [['field' => 'last_name', 'direction' => 'asc']],
            'pagination' => ['page' => 1, 'perPage' => 25],
            'groupBy' => $groupBy,
            'measure' => $measure,
        ];
    }

    private function phrase(string $raw): ?string
    {
        $phrase = trim($raw, " \t\n\r\0\x0B\"'");
        if ($phrase === '' || mb_strlen($phrase) > 120) {
            return null;
        }

        return $phrase;
    }

    private function normalize(string $question): string
    {
        $text = trim($question);
        $text = str_replace(['’', '`'], "'", $text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return rtrim($text, ' ?.!');
    }

    /**
     * @param  list<string>  $words
     */
    private function alternatives(array $words): string
    {
        $quoted = array_map(static fn (string $word): string => preg_quote($word, '/'), $words);

        return implode('|', $quoted);
    }
}
