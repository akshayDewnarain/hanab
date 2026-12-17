<?php

namespace Domain\Insights\State;

use Domain\Auth\Models\User;
use Domain\Insights\Models\InsightState;

/**
 * Remembers the last validated query for one user. Result rows are not stored.
 */
final class InsightStateStore
{
    public function find(User $user): ?InsightState
    {
        return InsightState::query()->where('user_id', $user->id)->first();
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array{titleKey?: string, titleParams?: array<string, string>, presentation?: string}|null  $hint
     * @param  array<string, mixed>|null  $cache
     */
    public function put(User $user, array $definition, ?array $hint, ?array $cache = null, bool $plan = false): int
    {
        $state = InsightState::query()->firstOrNew(['user_id' => $user->id]);
        $state->revision = (int) $state->revision + 1;
        $state->definition = $definition;
        if ($plan) {
            $state->presentation = ['mode' => 'plan'];
            $state->datasets = $cache;
        } else {
            $state->datasets = null;
            if (is_array($hint) && is_string($hint['titleKey'] ?? null)) {
                $state->presentation = [
                    'titleKey' => $hint['titleKey'],
                    'titleParams' => $this->params($hint['titleParams'] ?? []),
                    'presentation' => is_string($hint['presentation'] ?? null) ? $hint['presentation'] : 'full',
                ];
            } elseif (! $state->exists) {
                $state->presentation = [
                    'titleKey' => 'INSIGHTS_TITLE_RESULTS',
                    'titleParams' => [],
                    'presentation' => 'full',
                ];
            }
        }
        $state->save();

        return (int) $state->revision;
    }

    /**
     * @param  array<string, mixed>  $cache
     */
    public function refreshCache(User $user, array $cache): void
    {
        $state = $this->find($user);
        if ($state === null) {
            return;
        }
        $state->datasets = $cache;
        $state->save();
    }

    public function forget(User $user): void
    {
        InsightState::query()->where('user_id', $user->id)->delete();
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
}
