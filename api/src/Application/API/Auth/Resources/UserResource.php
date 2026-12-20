<?php

namespace Application\API\Auth\Resources;

use Domain\Auth\Http\Resources\UserResource as DomainUserResource;
use Domain\Auth\Models\User;
use Domain\Auth\Support\WorkspaceModules;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/** @property-read User $resource */
class UserResource extends DomainUserResource
{
    public function toArray($request): array|Arrayable|JsonSerializable
    {
        $firstRole = $this->resource->relationLoaded('roles')
            ? $this->resource->roles->first()
            : $this->resource->roles()->first();

        return [
            ...parent::toArray($request),
            'role_id' => $firstRole?->id,
            'role_name' => $firstRole?->name,
            'permissions' => $this->resource->getAllPermissions()
                ->map(static fn ($permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                ])
                ->values()
                ->all(),
            'roles' => $this->whenLoaded(
                'roles',
                fn () => $this->resource->roles->map(static fn ($role) => [
                    'id' => $role->id,
                    'name' => $role->name,
                ])->values()->all(),
            ),
            'employee_name' => $this->resource->relationLoaded('employee') && $this->resource->employee !== null
                ? trim($this->resource->employee->first_name.' '.$this->resource->employee->last_name)
                : null,
            'has_password' => $this->resource->hasPassword(),
            'security_complete' => $this->resource->hasCompletedSecurity(),
            'two_factor_confirmed_at' => $this->resource->two_factor_confirmed_at?->toIso8601String(),
            'profile_picture_url' => $this->resource->getFirstMediaUrl('profile_pictures'),
            'portal_access' => $this->resource->hasPortalAccess(),
            'internal_access' => $this->resource->hasInternalWorkspace(),
            'modules' => WorkspaceModules::forUser($this->resource),
            'insights_access' => WorkspaceModules::hasInsights($this->resource),
        ];
    }
}
