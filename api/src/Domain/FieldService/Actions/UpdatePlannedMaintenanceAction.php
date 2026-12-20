<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\PlannedMaintenanceData;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\Support\Actions\BaseAction;

class UpdatePlannedMaintenanceAction extends BaseAction
{
    public function execute(PlannedMaintenance $model, PlannedMaintenanceData $data): PlannedMaintenance
    {
        $model->fill($data->getUpdateData($model));
        $model->save();

        return $model;
    }
}
