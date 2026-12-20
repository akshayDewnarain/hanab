<?php

namespace Domain\FieldService\Policies;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\WorkOrder;
use Domain\Support\Policies\BasePolicy;

class WorkOrderPolicy extends BasePolicy
{
    protected function model(): string
    {
        return WorkOrder::class;
    }

    public function complete(User $auth, WorkOrder $workOrder): bool
    {
        return $auth->can('complete work orders');
    }

    public function cancel(User $auth, WorkOrder $workOrder): bool
    {
        return $auth->can('cancel work orders');
    }

    public function assign(User $auth, WorkOrder $workOrder): bool
    {
        return $auth->can('assign work order employees');
    }

    public function manageVisits(User $auth, WorkOrder $workOrder): bool
    {
        return $auth->can('manage work order visits');
    }

    public function manageTasks(User $auth, WorkOrder $workOrder): bool
    {
        return $auth->can('manage work order tasks');
    }

    public function manageMaterials(User $auth, WorkOrder $workOrder): bool
    {
        return $auth->can('manage work order materials');
    }

    public function manageFindings(User $auth, WorkOrder $workOrder): bool
    {
        return $auth->can('manage work order findings');
    }
}
