<?php

namespace Domain\Insights\Intelligence;

final class DisabledLanguageModel implements LanguageModel
{
    public function complete(array $request): ?string
    {
        return null;
    }
}
