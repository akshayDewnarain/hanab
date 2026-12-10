<?php

namespace Application\API\Employees\Resources;

use Domain\Employees\Http\Resources\OrganizationLevelResource as DomainOrganizationLevelResource;
use Domain\Employees\Models\Employee;
use Domain\Employees\Models\EmployeeRole;
use Domain\Employees\Models\OrganizationLevel;
use Illuminate\Http\Request;

class OrganizationLevelResource extends DomainOrganizationLevelResource
{
    public function toArray(Request $request): array
    {
        /** @var OrganizationLevel $level */
        $level = $this->resource;
        $user = $request->user();

        return [
            ...parent::toArray($request),
            'usage' => [
                'roles_count' => $user !== null && $user->can('viewAny', EmployeeRole::class)
                    ? EmployeeRole::query()->where('organization_level_id', $level->id)->count()
                    : null,
                'employees_count' => $user !== null && $user->can('viewAny', Employee::class)
                    ? Employee::query()
                        ->where('is_active', true)
                        ->whereHas('employeeRole', fn ($query) => $query->where('organization_level_id', $level->id))
                        ->count()
                    : null,
                'saved_active' => (bool) $level->is_active,
            ],
        ];
    }
}
