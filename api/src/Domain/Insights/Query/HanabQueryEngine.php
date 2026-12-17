<?php

namespace Domain\Insights\Query;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\Auth\Support\Maintainer;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\Employees\Models\EmployeeSkill;
use Domain\Insights\InsightException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class HanabQueryEngine
{
    /**
     * @return array{datasets: array<string, mixed>, durationMs: int}
     */
    public function run(User $user, QueryDefinition $query): array
    {
        $started = hrtime(true);
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement('SET SESSION MAX_EXECUTION_TIME=3000');
        }

        try {
            $builder = $this->baseQuery($user, $query);
            $total = (clone $builder)->count();
            $locations = $this->employeesByLocation($builder);
            $roles = $query->groupBy === 'role' ? $this->employeesByRole($builder) : [];
            $groups = $query->measure === 'skill_links'
                ? $this->skillLinksByLocation($builder)
                : ($query->groupBy === 'role' ? $roles : $locations);

            $datasets = [
                'summary' => [
                    'kind' => 'scalar',
                    'value' => $query->measure === 'skill_links'
                        ? array_sum(array_column($groups, 'value'))
                        : $total,
                ],
                'by_location' => [
                    'kind' => 'collection',
                    'rows' => $query->groupBy === 'role' ? $roles : $locations,
                    'total' => count($query->groupBy === 'role' ? $roles : $locations),
                ],
            ];

            if ($query->operation === 'aggregate') {
                $datasets['groups'] = [
                    'kind' => 'collection',
                    'rows' => $groups,
                    'total' => count($groups),
                    'page' => 1,
                    'perPage' => count($groups),
                ];
            } else {
                $datasets['employees'] = $this->employeePage($builder, $query, $total);
            }

            return [
                'datasets' => $datasets,
                'durationMs' => (int) ((hrtime(true) - $started) / 1_000_000),
            ];
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET SESSION MAX_EXECUTION_TIME=0');
            }
        }
    }

    /**
     * @return Builder<Employee>
     */
    private function baseQuery(User $user, QueryDefinition $query): Builder
    {
        $builder = Employee::query()->select('employees.*');
        $this->applyFilters($user, $builder, $query->filters);
        if (! $this->filtersActiveState($query->filters) && ! $this->canSeeInactive($user)) {
            $builder->where('employees.is_active', true);
        }

        return $builder;
    }

    /**
     * @param  list<QueryFilter>  $filters
     * @param  Builder<Employee>  $builder
     */
    private function applyFilters(User $user, Builder $builder, array $filters): void
    {
        foreach ($filters as $filter) {
            if ($filter->operator === 'or') {
                $builder->where(function (Builder $group) use ($user, $filter): void {
                    $first = true;
                    foreach ($filter->filters as $child) {
                        $group->{$first ? 'where' : 'orWhere'}(function (Builder $inner) use ($user, $child): void {
                            $this->applyFilters($user, $inner, [$child]);
                        });
                        $first = false;
                    }
                });

                continue;
            }

            if ($filter->relation !== null) {
                $this->applyRelation($builder, $filter);

                continue;
            }

            if ($filter->field === 'is_active' && $filter->value === false && ! $this->canSeeInactive($user)) {
                throw new InsightException('INACTIVE_FORBIDDEN', 'Inactive employees are not available.', [], 403);
            }

            $this->applyColumn($builder, 'employees', (string) $filter->field, (string) $filter->operator, $filter->value);
        }
    }

    /**
     * @param  Builder<Employee>  $builder
     */
    private function applyRelation(Builder $builder, QueryFilter $filter): void
    {
        $relation = match ($filter->relation) {
            'skills' => 'skills',
            'certificates' => 'certificates',
            'role' => 'employeeRole',
            'location' => 'employeeLocation',
            default => throw new InsightException('INVALID_QUERY', 'The query is not allowed.', ['relation']),
        };

        $absent = ($filter->operator === 'exists' && $filter->value === false)
            || ($filter->operator === 'is_null' && $filter->value === true);

        $constraint = function (Builder $related) use ($filter): void {
            $this->constrainCatalog($related, (string) $filter->relation);
            foreach ($filter->filters as $nested) {
                if ($filter->relation === 'skills' && $nested->field === 'level') {
                    $related->where('employee_skills.level', $nested->value);

                    continue;
                }

                if (in_array($filter->relation, ['skills', 'certificates'], true) && $nested->field === 'name') {
                    $this->applyIdentity($related, (string) $nested->operator, (string) $nested->value);

                    continue;
                }

                $this->applyColumn($related, $related->getModel()->getTable(), (string) $nested->field, (string) $nested->operator, $nested->value);
            }
        };

        if ($absent) {
            $builder->whereDoesntHave($relation, $constraint);

            return;
        }

        $builder->whereHas($relation, $constraint);
    }

    private function constrainCatalog(Builder $related, string $relation): void
    {
        if (in_array($relation, ['skills', 'certificates'], true)) {
            $related->where($related->qualifyColumn('is_active'), true);
        }
    }

    private function applyIdentity(Builder $related, string $operator, string $value): void
    {
        $needle = mb_strtolower(trim($value));
        $name = $related->qualifyColumn('name');
        $code = $related->qualifyColumn('code');
        $synonyms = $related->qualifyColumn('synonyms');

        if ($operator === 'equals') {
            $related->where(function (Builder $inner) use ($name, $code, $needle): void {
                $inner->whereRaw('LOWER('.$name.') = ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE('.$code.', \'\')) = ?', [$needle]);
            });

            return;
        }

        $pattern = '%'.$this->escapeLike($needle).'%';
        $related->where(function (Builder $inner) use ($name, $code, $synonyms, $pattern): void {
            $inner->whereRaw($this->likeExpression($name), [$pattern])
                ->orWhereRaw($this->likeExpression('COALESCE('.$code.', \'\')'), [$pattern])
                ->orWhereRaw($this->likeExpression('COALESCE('.$synonyms.', \'\')'), [$pattern]);
        });
    }

    /**
     * @param  Builder<Employee>|Builder<Model>  $builder
     */
    private function applyColumn(Builder $builder, string $table, string $field, string $operator, mixed $value): void
    {
        $column = $table.'.'.$field;
        if ($operator === 'equals') {
            $builder->where($column, $value);

            return;
        }
        if ($operator === 'contains' && is_string($value)) {
            $builder->whereRaw($this->likeExpression($column), ['%'.$this->escapeLike(mb_strtolower(trim($value))).'%']);

            return;
        }
        if ($operator === 'in' && is_array($value)) {
            $builder->whereIn($column, $value);

            return;
        }
        if ($operator === 'is_null') {
            $value === true ? $builder->whereNull($column) : $builder->whereNotNull($column);
        }
    }

    /**
     * @param  Builder<Employee>  $builder
     * @return list<array{label: string|null, value: int}>
     */
    private function employeesByLocation(Builder $builder): array
    {
        $counts = (clone $builder)
            ->reorder()
            ->select('employees.employee_location_id')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('employees.employee_location_id')
            ->get();

        return $this->labelCounts($counts, 'employee_location_id', EmployeeLocation::class);
    }

    /**
     * @param  Builder<Employee>  $builder
     * @return list<array{label: string|null, value: int}>
     */
    private function employeesByRole(Builder $builder): array
    {
        $counts = (clone $builder)
            ->reorder()
            ->select('employees.employee_role_id')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('employees.employee_role_id')
            ->get();

        return $this->labelCounts($counts, 'employee_role_id', EmployeeRole::class);
    }

    /**
     * @param  Builder<Employee>  $builder
     * @return list<array{label: string|null, value: int}>
     */
    private function skillLinksByLocation(Builder $builder): array
    {
        $counts = EmployeeSkill::query()
            ->join('employees', 'employees.id', '=', 'employee_skills.employee_id')
            ->whereIn('employee_skills.employee_id', (clone $builder)->reorder()->select('employees.id'))
            ->whereExists(function ($catalog): void {
                $catalog->selectRaw('1')
                    ->from('skills')
                    ->whereColumn('skills.id', 'employee_skills.skill_id')
                    ->where('skills.is_active', true);
            })
            ->select('employees.employee_location_id')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('employees.employee_location_id')
            ->get();

        return $this->labelCounts($counts, 'employee_location_id', EmployeeLocation::class);
    }

    /**
     * @param  Collection<int, mixed>  $counts
     * @param  class-string<Model>  $model
     * @return list<array{label: string|null, value: int}>
     */
    private function labelCounts($counts, string $foreignKey, string $model): array
    {
        $ids = $counts->pluck($foreignKey)->filter()->all();
        $names = $model::query()->whereIn('id', $ids)->pluck('name', 'id');
        $rows = [];
        foreach ($counts as $count) {
            $id = $count->{$foreignKey} === null ? null : (int) $count->{$foreignKey};
            $rows[] = [
                'label' => $id === null ? null : (string) ($names[$id] ?? ''),
                'value' => (int) $count->aggregate,
            ];
        }

        usort($rows, fn (array $left, array $right): int => $right['value'] <=> $left['value']);

        return $rows;
    }

    /**
     * @param  Builder<Employee>  $builder
     * @return array<string, mixed>
     */
    private function employeePage(Builder $builder, QueryDefinition $query, int $total): array
    {
        $sorted = (clone $builder)->with([
            'employeeRole:id,name',
            'employeeLocation:id,name',
            'skills' => fn ($skills) => $skills->where('skills.is_active', true)->select('skills.id', 'skills.name'),
        ]);

        $sorts = $query->sort === [] ? [['field' => 'last_name', 'direction' => 'asc']] : $query->sort;
        foreach ($sorts as $sort) {
            $sorted->orderBy('employees.'.$sort['field'], $sort['direction']);
        }
        $sorted->orderBy('employees.id');

        $rows = [];
        foreach ($sorted->forPage($query->page, $query->perPage)->get() as $employee) {
            $rows[] = $this->present($employee, $query->fields);
        }

        return [
            'kind' => 'collection',
            'rows' => $rows,
            'total' => $total,
            'page' => $query->page,
            'perPage' => $query->perPage,
        ];
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function present(Employee $employee, array $fields): array
    {
        $row = ['id' => $employee->id];
        $selected = $fields === [] ? ['first_name', 'last_name', 'role', 'location', 'skills'] : $fields;
        foreach ($selected as $field) {
            $row[$field] = match ($field) {
                'role' => $employee->employeeRole?->name,
                'location' => $employee->employeeLocation?->name,
                'skills' => $employee->skills->pluck('name')->implode(', '),
                'start_date' => $employee->start_date?->format('Y-m-d'),
                'is_active' => (bool) $employee->is_active,
                default => $employee->getAttribute($field),
            };
        }

        if (isset($row['first_name']) || isset($row['last_name'])) {
            $row['name'] = trim((string) $employee->first_name.' '.(string) $employee->last_name);
        }

        return $row;
    }

    /**
     * @param  list<QueryFilter>  $filters
     */
    private function filtersActiveState(array $filters): bool
    {
        foreach ($filters as $filter) {
            if ($filter->field === 'is_active') {
                return true;
            }
        }

        return false;
    }

    public function canViewInactive(User $user): bool
    {
        return $this->canSeeInactive($user);
    }

    private function canSeeInactive(User $user): bool
    {
        return Maintainer::allows($user, PermissionService::updatePermission(Employee::class));
    }

    private function likeExpression(string $expression): string
    {
        return 'LOWER('.$expression.') LIKE ? ESCAPE \'!\'';
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
