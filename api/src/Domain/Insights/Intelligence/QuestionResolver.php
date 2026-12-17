<?php

namespace Domain\Insights\Intelligence;

/**
 * Recognizes a workforce question from a known sentence, then from the semantic registry.
 * When a model is enabled, the dashboard planner runs first and this resolver is the fallback.
 */
final class QuestionResolver
{
    public function __construct(
        private DutchQuestionInterpreter $patterns,
        private SemanticQuestionInterpreter $semantic,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function resolve(string $question): array
    {
        $pattern = $this->patterns->interpret($question);
        if (is_array($pattern)) {
            $pattern['source'] = 'pattern';

            return $pattern;
        }

        $semantic = $this->semantic->interpret($question);
        if (is_array($semantic)) {
            $semantic['source'] = 'semantic';

            return $semantic;
        }

        return ['source' => 'semantic'];
    }
}
