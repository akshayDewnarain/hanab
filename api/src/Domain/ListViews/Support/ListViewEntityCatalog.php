<?php

namespace Domain\ListViews\Support;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\Auth\Support\WorkspaceModules;
use Domain\Employees\Helpers\CertificateHelper;
use Domain\Employees\Helpers\EmployeeCertificateHelper;
use Domain\Employees\Helpers\EmployeeHelper;
use Domain\Employees\Helpers\EmployeeLocationHelper;
use Domain\Employees\Helpers\EmployeeRoleHelper;
use Domain\Employees\Helpers\EmployeeSkillHelper;
use Domain\Employees\Helpers\OrganizationLevelHelper;
use Domain\Employees\Helpers\SkillHelper;
use Domain\Employees\Models\Certificate;
use Domain\Employees\Models\EmployeeCertificate;
use Domain\Employees\Models\EmployeeLocation;
use Domain\Employees\Models\EmployeeRole;
use Domain\Employees\Models\EmployeeSkill;
use Domain\Employees\Models\OrganizationLevel;
use Domain\Employees\Models\Skill;
use Domain\FieldService\Helpers\CustomerHelper;
use Domain\FieldService\Helpers\PlannedMaintenanceHelper;
use Domain\FieldService\Helpers\ServiceRequestHelper;
use Domain\FieldService\Helpers\ServiceSiteHelper;
use Domain\FieldService\Helpers\WorkOrderHelper;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Helpers\BaseHelper;
use Spatie\QueryBuilder\AllowedFilter;

final class ListViewEntityCatalog
{
    /**
     * @return list<string>
     */
    public static function entities(): array
    {
        return array_keys(self::definitions());
    }

    public static function supports(string $entity): bool
    {
        return array_key_exists($entity, self::definitions());
    }

    public static function canAccess(User $user, string $entity): bool
    {
        $definition = self::definitions()[$entity] ?? null;
        if ($definition === null) {
            return false;
        }

        if ($definition['workspace'] !== null && ! WorkspaceModules::allows($user, $definition['workspace'])) {
            return false;
        }

        $access = $definition['access'];

        return $access($user);
    }

    /**
     * @return class-string<BaseHelper>|null
     */
    public static function helper(string $entity): ?string
    {
        return self::definitions()[$entity]['helper'] ?? null;
    }

    /**
     * @return list<string>
     */
    public static function filterable(string $entity): array
    {
        $helper = self::helper($entity);
        if ($helper === null) {
            return [];
        }

        $names = [];
        foreach ($helper::filterable() as $filter) {
            if ($filter instanceof AllowedFilter) {
                $names[] = $filter->getName();
            } elseif (is_string($filter)) {
                $names[] = $filter;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @return list<string>
     */
    public static function sortable(string $entity): array
    {
        $helper = self::helper($entity);

        return $helper === null ? [] : array_values($helper::sortable());
    }

    public static function allowsFilterKey(string $entity, string $key): bool
    {
        if (in_array($key, self::filterable($entity), true)) {
            return true;
        }

        if (str_ends_with($key, '_between')) {
            $field = substr($key, 0, -strlen('_between'));

            return in_array($field, self::sortable($entity), true)
                || in_array($key, self::filterable($entity), true);
        }

        return false;
    }

    /**
     * @return array<string, array{helper: class-string<BaseHelper>, workspace: string|null, access: callable(User): bool}>
     */
    private static function definitions(): array
    {
        return [
            'customers' => [
                'helper' => CustomerHelper::class,
                'workspace' => WorkspaceModules::FIELD_SERVICE,
                'access' => fn (User $user): bool => WorkOrderGuard::canReadCustomers($user),
            ],
            'service-sites' => [
                'helper' => ServiceSiteHelper::class,
                'workspace' => WorkspaceModules::FIELD_SERVICE,
                'access' => fn (User $user): bool => WorkOrderGuard::canReadCustomers($user),
            ],
            'work-orders' => [
                'helper' => WorkOrderHelper::class,
                'workspace' => WorkspaceModules::FIELD_SERVICE,
                'access' => fn (User $user): bool => $user->can('view work_orders'),
            ],
            'service-requests' => [
                'helper' => ServiceRequestHelper::class,
                'workspace' => WorkspaceModules::FIELD_SERVICE,
                'access' => fn (User $user): bool => $user->can('view service_requests'),
            ],
            'planned-maintenances' => [
                'helper' => PlannedMaintenanceHelper::class,
                'workspace' => WorkspaceModules::FIELD_SERVICE,
                'access' => fn (User $user): bool => $user->can('view planned_maintenances'),
            ],
            'employees' => [
                'helper' => EmployeeHelper::class,
                'workspace' => WorkspaceModules::EMPLOYEE_LOOKUP,
                'access' => fn (User $user): bool => WorkspaceModules::allows($user, WorkspaceModules::EMPLOYEE_LOOKUP),
            ],
            'organization-levels' => [
                'helper' => OrganizationLevelHelper::class,
                'workspace' => WorkspaceModules::SMOELENBOEK,
                'access' => fn (User $user): bool => $user->can('view '.self::resource(OrganizationLevel::class)),
            ],
            'employee-locations' => [
                'helper' => EmployeeLocationHelper::class,
                'workspace' => WorkspaceModules::SMOELENBOEK,
                'access' => fn (User $user): bool => $user->can('view '.self::resource(EmployeeLocation::class)),
            ],
            'employee-roles' => [
                'helper' => EmployeeRoleHelper::class,
                'workspace' => WorkspaceModules::SMOELENBOEK,
                'access' => fn (User $user): bool => $user->can('view '.self::resource(EmployeeRole::class)),
            ],
            'skills' => [
                'helper' => SkillHelper::class,
                'workspace' => WorkspaceModules::SMOELENBOEK,
                'access' => fn (User $user): bool => $user->can('view '.self::resource(Skill::class)),
            ],
            'certificates' => [
                'helper' => CertificateHelper::class,
                'workspace' => WorkspaceModules::SMOELENBOEK,
                'access' => fn (User $user): bool => $user->can('view '.self::resource(Certificate::class)),
            ],
            'employee-skills' => [
                'helper' => EmployeeSkillHelper::class,
                'workspace' => WorkspaceModules::SMOELENBOEK,
                'access' => fn (User $user): bool => $user->can('view '.self::resource(EmployeeSkill::class)),
            ],
            'employee-certificates' => [
                'helper' => EmployeeCertificateHelper::class,
                'workspace' => WorkspaceModules::SMOELENBOEK,
                'access' => fn (User $user): bool => $user->can('view '.self::resource(EmployeeCertificate::class)),
            ],
        ];
    }

    private static function resource(string $modelClass): string
    {
        return PermissionService::resourceKey($modelClass);
    }
}
