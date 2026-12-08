<?php

namespace Domain\Insights\Intelligence;

use Domain\Insights\InsightException;
use Domain\Insights\Query\QueryValidator;
use Domain\Insights\Semantic\SemanticRegistry;

/**
 * Asks a language model for a QueryDefinition. The model sees the registry and the question.
 * One invalid reply may be repaired. The result is still validated before it can be executed.
 */
final class ModelQuestionInterpreter
{
    private const INSTRUCTION = <<<'TEXT'
You translate one workforce question into JSON. Reply with JSON only, without Markdown.
Use only resources, fields, relations, operators, and aggregations present in the registry.
Do not write SQL. Do not calculate counts. Do not invent employees or permissions.
The application calculates every number after validation.
Shape: {"query":{"schemaVersion":1,"resource":"employee","operation":"search","filters":[],"fields":["first_name","last_name","role","location","skills"],"sort":[{"field":"last_name","direction":"asc"}],"pagination":{"page":1,"perPage":25},"groupBy":null,"measure":"employees"},"titleKey":"INSIGHTS_TITLE_RESULTS","titleParams":{}}
Allowed titleKey values: INSIGHTS_TITLE_SKILL, INSIGHTS_TITLE_CERTIFICATE, INSIGHTS_TITLE_DISTRIBUTION, INSIGHTS_TITLE_MISSING, INSIGHTS_TITLE_LOCATIONS, INSIGHTS_TITLE_RESULTS, INSIGHTS_TITLE_DIRECTORY, INSIGHTS_TITLE_ROLES.
An overview of every colleague is an employee search with no relation filter. Active employees are applied by the application.
If a name or place is missing, reply {"status":"ambiguous","choices":["INSIGHTS_EXAMPLE_SKILL"]}.
If the question is outside the registry, reply {"status":"unsupported"}.
TEXT;

    private const TITLES = [
        'INSIGHTS_TITLE_SKILL',
        'INSIGHTS_TITLE_CERTIFICATE',
        'INSIGHTS_TITLE_DISTRIBUTION',
        'INSIGHTS_TITLE_MISSING',
        'INSIGHTS_TITLE_LOCATIONS',
        'INSIGHTS_TITLE_RESULTS',
        'INSIGHTS_TITLE_DIRECTORY',
        'INSIGHTS_TITLE_ROLES',
    ];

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
        private QueryValidator $validator,
    ) {}

    public function enabled(): bool
    {
        return (bool) config('insights.model.enabled');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function interpret(string $question): ?array
    {
        $errors = [];
        $previous = null;

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $raw = $this->model->complete([
                    'instruction' => self::INSTRUCTION,
                    'registry' => $this->registry->describe(),
                    'question' => $question,
                    'errors' => $errors,
                    'previous' => $previous,
                ]);
            } catch (\Throwable) {
                return null;
            }

            if (! is_string($raw) || trim($raw) === '') {
                return null;
            }

            $decoded = $this->decode($raw);
            if ($decoded === null) {
                if ($attempt === 1) {
                    return null;
                }
                $errors = ['json'];
                $previous = mb_substr($raw, 0, 500);

                continue;
            }

            $status = $decoded['status'] ?? null;
            if ($status === 'ambiguous') {
                return [
                    'ambiguous' => true,
                    'choices' => $this->choices($decoded['choices'] ?? []),
                ];
            }
            if ($status === 'unsupported' || ! isset($decoded['query']) || ! is_array($decoded['query'])) {
                return null;
            }

            try {
                $query = $this->validator->validate($decoded['query']);
            } catch (InsightException $exception) {
                if ($attempt === 1) {
                    return null;
                }
                $errors = $exception->errors;
                $previous = ['query' => $decoded['query']];

                continue;
            }

            return [
                'query' => $query->toArray(),
                'titleKey' => $this->title($decoded['titleKey'] ?? null),
                'titleParams' => $this->params($decoded['titleParams'] ?? []),
            ];
        }

        return null;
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

    private function title(mixed $title): string
    {
        return is_string($title) && in_array($title, self::TITLES, true)
            ? $title
            : 'INSIGHTS_TITLE_RESULTS';
    }

    /**
     * @return array<string, string>
     */
    private function params(mixed $params): array
    {
        if (! is_array($params)) {
            return [];
        }
        $name = $params['name'] ?? null;
        if (! is_string($name)) {
            return [];
        }
        $name = trim(strip_tags($name));
        if ($name === '' || mb_strlen($name) > 80) {
            return [];
        }

        return ['name' => $name];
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
