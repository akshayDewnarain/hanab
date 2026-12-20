<?php

namespace Domain\FieldService\Support;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\WorkOrder;
use Illuminate\Validation\ValidationException;

final class WorkOrderGuard
{
    public static function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    public static function permit(string $permission): User
    {
        $user = self::user();
        abort_unless($user->can($permission), 403);

        return $user;
    }

    public static function open(WorkOrder $workOrder): void
    {
        if ($workOrder->isClosed()) {
            throw ValidationException::withMessages([
                'work_order' => __('field_service.closed'),
            ]);
        }
    }

    public static function visit(WorkOrder $workOrder, ServiceVisit $visit): void
    {
        abort_unless($visit->work_order_id === $workOrder->id, 404);
    }

    public static function canReadCustomers(User $user): bool
    {
        return $user->can('view customers')
            || $user->can('view work_orders')
            || $user->can('create work_orders')
            || $user->can('view service_requests')
            || $user->can('create service_requests')
            || $user->can('view planned_maintenances')
            || $user->can('create planned_maintenances');
    }
}
