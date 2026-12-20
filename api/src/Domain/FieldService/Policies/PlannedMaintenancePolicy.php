<?php

namespace Domain\FieldService\Policies;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\Support\Policies\BasePolicy;

class PlannedMaintenancePolicy extends BasePolicy
{
    protected function model(): string
    {
        return PlannedMaintenance::class;
    }

    public function link(User $auth, PlannedMaintenance $plannedMaintenance): bool
    {
        return $auth->can('link planned maintenance work orders');
    }
}
