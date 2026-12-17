<?php

namespace Domain\Insights\Intelligence;

interface LanguageModel
{
    /**
     * Translate one request into raw model text.
     * The request contains the question and registry metadata, never employee rows.
     *
     * @param  array{instruction: string, registry: mixed, question: string, errors: list<string>, previous: mixed, catalog?: mixed, plan?: mixed}  $request
     */
    public function complete(array $request): ?string;
}
