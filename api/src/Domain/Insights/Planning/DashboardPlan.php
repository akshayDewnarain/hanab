<?php

namespace Domain\Insights\Planning;

use Domain\Insights\Query\QueryDefinition;

/**
 * AI-authored description of a dashboard. It names queries and components.
 * It does not contain dataset values.
 */
final class DashboardPlan
{
    public const SCHEMA_VERSION = 1;

    public const MAX_QUERIES = 6;

    public const MAX_COMPONENTS = 8;

    /**
     * @param  array<string, QueryDefinition>  $queries
     * @param  list<array<string, mixed>>  $components
     */
    public function __construct(
        public int $schemaVersion,
        public string $title,
        public array $queries,
        public array $components,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $queries = [];
        foreach ($this->queries as $name => $query) {
            $queries[$name] = $query->toArray();
        }

        return [
            'schemaVersion' => $this->schemaVersion,
            'title' => $this->title,
            'queries' => $queries,
            'components' => $this->components,
        ];
    }
}
