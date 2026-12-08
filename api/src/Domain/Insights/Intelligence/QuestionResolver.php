<?php

namespace Domain\Insights\Intelligence;

/**
 * Uses a known sentence first, then the semantic registry, then a configured model.
 * A model is never required for a question the registry can already classify.
 */
final class QuestionResolver
{
    public function __construct(
        private DutchQuestionInterpreter $patterns,
        private SemanticQuestionInterpreter $semantic,
        private ModelQuestionInterpreter $model,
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

        if (! $this->model->enabled()) {
            return ['source' => 'semantic'];
        }

        $modeled = $this->model->interpret($question);
        if (! is_array($modeled)) {
            return ['source' => 'model'];
        }
        $modeled['source'] = 'model';

        return $modeled;
    }
}
