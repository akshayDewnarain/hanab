<?php

namespace Domain\Insights\Query;

use Domain\Auth\Models\User;

/**
 * Runs each distinct validated query once. Matching definitions share one result.
 * A layout-only revision can reuse a previous result for the same user and permission.
 */
final class QueryRunner
{
    public function __construct(private HanabQueryEngine $engine) {}

    /**
     * @param  array<string, QueryDefinition>  $queries
     * @param  array<string, mixed>|null  $cache
     * @return array{byName: array<string, array<string, mixed>>, executed: int, cache: array<string, mixed>}
     */
    public function run(User $user, array $queries, ?array $cache, bool $reuse): array
    {
        $visible = $this->engine->canViewInactive($user);
        $stored = [];
        if ($reuse && is_array($cache) && ($cache['inactiveVisible'] ?? null) === $visible && is_array($cache['entries'] ?? null)) {
            $stored = $cache['entries'];
        }

        $byName = [];
        $fresh = [];
        $executed = 0;
        foreach ($queries as $name => $query) {
            $hash = hash('sha256', (string) json_encode($query->toArray()));
            if (isset($fresh[$hash]) && is_array($fresh[$hash])) {
                $byName[$name] = $fresh[$hash];

                continue;
            }
            if (isset($stored[$hash]) && is_array($stored[$hash])) {
                $fresh[$hash] = $stored[$hash];
                $byName[$name] = $stored[$hash];

                continue;
            }

            $result = $this->engine->run($user, $query);
            $fresh[$hash] = $result['datasets'];
            $byName[$name] = $result['datasets'];
            $executed++;
        }

        return [
            'byName' => $byName,
            'executed' => $executed,
            'cache' => [
                'inactiveVisible' => $visible,
                'entries' => $fresh,
            ],
        ];
    }
}
