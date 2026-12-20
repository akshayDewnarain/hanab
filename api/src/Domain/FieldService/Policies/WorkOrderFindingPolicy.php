<?php

namespace Domain\FieldService\Policies;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\WorkOrderFinding;
use Domain\Support\Policies\BasePolicy;

class WorkOrderFindingPolicy extends BasePolicy
{
    protected function model(): string
    {
        return WorkOrderFinding::class;
    }

    public function viewAny(User $auth): bool
    {
        return $auth->can('view work_orders');
    }

    public function view(User $auth, WorkOrderFinding $finding): bool
    {
        return $auth->can('view work_orders');
    }

    public function create(User $auth): bool
    {
        return $auth->can('manage work order findings');
    }
}
