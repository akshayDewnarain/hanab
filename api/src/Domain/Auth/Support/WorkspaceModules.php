<?php

namespace Domain\Auth\Support;

use Domain\Auth\Models\User;

final class WorkspaceModules
{
    public const SMOELENBOEK = 'smoelenboek';

    public const FIELD_SERVICE = 'field-service';

    public const EMPLOYEE_LOOKUP = 'employee-lookup';

    /**
     * @return list<string>
     */
    public static function forUser(User $user): array
    {
        $modules = [];
        if ($user->can('access smoelenboek')) {
            $modules[] = self::SMOELENBOEK;
        }
        if ($user->can('access field service')) {
            $modules[] = self::FIELD_SERVICE;
        }

        return $modules;
    }

    public static function allows(User $user, string $workspace): bool
    {
        return match ($workspace) {
            self::SMOELENBOEK => $user->can('access smoelenboek'),
            self::FIELD_SERVICE => $user->can('access field service'),
            self::EMPLOYEE_LOOKUP => $user->can('access smoelenboek')
                || ($user->can('access field service') && $user->can('view employees')),
            default => false,
        };
    }

    public static function hasInsights(User $user): bool
    {
        return $user->hasRole('super-admin');
    }
}
