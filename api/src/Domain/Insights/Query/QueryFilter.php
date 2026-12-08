<?php

namespace Domain\Insights\Query;

final class QueryFilter
{
    /**
     * @param  list<QueryFilter>  $filters
     */
    public function __construct(
        public ?string $field,
        public ?string $relation,
        public ?string $operator,
        public mixed $value,
        public array $filters = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'field' => $this->field,
            'relation' => $this->relation,
            'operator' => $this->operator,
            'value' => $this->value,
            'filters' => $this->filters === []
                ? null
                : array_map(fn (QueryFilter $filter): array => $filter->toArray(), $this->filters),
        ], fn (mixed $value): bool => $value !== null);
    }
}
