<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Models\PlannedMaintenance;
use Domain\Support\Actions\BaseAction;

class DeletePlannedMaintenanceAction extends BaseAction
{
    public function execute(PlannedMaintenance $model): bool
    {
        return (bool) $model->delete();
    }
}
