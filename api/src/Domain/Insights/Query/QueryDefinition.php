<?php

namespace Domain\Insights\Query;

final class QueryDefinition
{
    public const SCHEMA_VERSION = 1;

    public const MAX_PER_PAGE = 50;

    public const MAX_FILTERS = 12;

    public const MAX_DEPTH = 2;

    /**
     * @param  list<QueryFilter>  $filters
     * @param  list<string>  $fields
     * @param  list<array{field: string, direction: string}>  $sort
     */
    public function __construct(
        public int $schemaVersion,
        public string $resource,
        public string $operation,
        public array $filters,
        public array $fields,
        public array $sort,
        public int $page,
        public int $perPage,
        public ?string $groupBy,
        public string $measure,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schemaVersion' => $this->schemaVersion,
            'resource' => $this->resource,
            'operation' => $this->operation,
            'filters' => array_map(fn (QueryFilter $filter): array => $filter->toArray(), $this->filters),
            'fields' => $this->fields,
            'sort' => $this->sort,
            'pagination' => [
                'page' => $this->page,
                'perPage' => $this->perPage,
            ],
            'groupBy' => $this->groupBy,
            'measure' => $this->measure,
        ];
    }
}
