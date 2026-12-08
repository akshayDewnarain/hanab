<?php

namespace Domain\Insights\Semantic;

/**
 * Business concepts the query layer is allowed to know about.
 * Descriptions use public names only. They do not include table names or credentials.
 */
final class SemanticRegistry
{
    /**
     * @param  array<string, array<string, mixed>>  $resources
     */
    public function __construct(private array $resources) {}

    public static function hanab(): self
    {
        return new self([
            'employee' => [
                'queryable' => true,
                'synonyms' => ['medewerker', 'medewerkers', 'collega', "collega's", 'collegas', 'personeel', 'employee', 'employees', 'colleague', 'colleagues', 'staff', 'people', 'mensen'],
                'operations' => ['search', 'count', 'aggregate'],
                'groupBy' => ['location', 'role'],
                'measures' => ['employees', 'skill_links'],
                'fields' => [
                    'first_name' => ['type' => 'string', 'filterable' => true, 'sortable' => true],
                    'last_name' => ['type' => 'string', 'filterable' => true, 'sortable' => true],
                    'initials' => ['type' => 'string', 'filterable' => false, 'sortable' => false],
                    'employee_number' => ['type' => 'string', 'filterable' => true, 'sortable' => true],
                    'business_email' => ['type' => 'string', 'filterable' => true, 'sortable' => false],
                    'business_phone' => ['type' => 'string', 'filterable' => false, 'sortable' => false],
                    'employment_type' => ['type' => 'string', 'filterable' => true, 'sortable' => false],
                    'start_date' => ['type' => 'date', 'filterable' => false, 'sortable' => true],
                    'is_active' => ['type' => 'boolean', 'filterable' => true, 'sortable' => false],
                    'role' => ['type' => 'string', 'filterable' => false, 'sortable' => false],
                    'location' => ['type' => 'string', 'filterable' => false, 'sortable' => false],
                    'skills' => ['type' => 'string', 'filterable' => false, 'sortable' => false],
                ],
                'relations' => [
                    'skills' => [
                        'synonyms' => ['vaardigheid', 'vaardigheden', 'skill', 'skills', 'expertise'],
                        'fields' => [
                            'name' => ['type' => 'string'],
                            'level' => ['type' => 'integer'],
                        ],
                    ],
                    'certificates' => [
                        'synonyms' => ['certificaat', 'certificaten', 'diploma', 'certificate', 'certificates'],
                        'fields' => [
                            'name' => ['type' => 'string'],
                        ],
                    ],
                    'role' => [
                        'synonyms' => ['rol', 'functie', 'role', 'function', 'job'],
                        'fields' => [
                            'name' => ['type' => 'string'],
                        ],
                    ],
                    'location' => [
                        'synonyms' => ['werklocatie', 'locatie', 'vestiging', 'location', 'locations'],
                        'fields' => [
                            'name' => ['type' => 'string'],
                        ],
                    ],
                ],
            ],
            'skill' => [
                'queryable' => false,
                'synonyms' => ['vaardigheid', 'vaardigheden', 'skill', 'skills', 'expertise'],
                'operations' => [],
                'groupBy' => [],
                'measures' => [],
                'fields' => [
                    'name' => ['type' => 'string', 'filterable' => true, 'sortable' => true],
                    'code' => ['type' => 'string', 'filterable' => true, 'sortable' => false],
                    'category' => ['type' => 'string', 'filterable' => true, 'sortable' => false],
                    'is_active' => ['type' => 'boolean', 'filterable' => true, 'sortable' => false],
                ],
                'relations' => [],
            ],
            'certificate' => [
                'queryable' => false,
                'synonyms' => ['certificaat', 'certificaten', 'diploma', 'certificate', 'certificates'],
                'operations' => [],
                'groupBy' => [],
                'measures' => [],
                'fields' => [
                    'name' => ['type' => 'string', 'filterable' => true, 'sortable' => true],
                    'code' => ['type' => 'string', 'filterable' => true, 'sortable' => false],
                    'category' => ['type' => 'string', 'filterable' => true, 'sortable' => false],
                    'is_active' => ['type' => 'boolean', 'filterable' => true, 'sortable' => false],
                ],
                'relations' => [],
            ],
            'location' => [
                'queryable' => false,
                'synonyms' => ['werklocatie', 'locatie', 'vestiging', 'location', 'locations'],
                'operations' => [],
                'groupBy' => [],
                'measures' => [],
                'fields' => [
                    'name' => ['type' => 'string', 'filterable' => true, 'sortable' => true],
                ],
                'relations' => [],
            ],
            'role' => [
                'queryable' => false,
                'synonyms' => ['rol', 'functie', 'role', 'function', 'job'],
                'operations' => [],
                'groupBy' => [],
                'measures' => [],
                'fields' => [
                    'name' => ['type' => 'string', 'filterable' => true, 'sortable' => true],
                ],
                'relations' => [],
            ],
        ]);
    }

    public function has(string $resource): bool
    {
        return isset($this->resources[$resource]);
    }

    /**
     * @return array<string, mixed>
     */
    public function resource(string $resource): array
    {
        return $this->resources[$resource] ?? [];
    }

    /**
     * @return list<string>
     */
    public function synonyms(string $resource): array
    {
        $synonyms = $this->resources[$resource]['synonyms'] ?? [];

        return array_values(array_filter($synonyms, 'is_string'));
    }

    /**
     * Public metadata for a later interpreter. No table names and no sensitive HR fields.
     *
     * @return list<array<string, mixed>>
     */
    public function describe(): array
    {
        $description = [];
        foreach ($this->resources as $name => $resource) {
            $description[] = [
                'resource' => $name,
                'queryable' => (bool) ($resource['queryable'] ?? false),
                'synonyms' => $resource['synonyms'],
                'operations' => $resource['operations'],
                'groupBy' => $resource['groupBy'],
                'measures' => $resource['measures'],
                'fields' => $resource['fields'],
                'relations' => $resource['relations'],
            ];
        }

        return $description;
    }
}
