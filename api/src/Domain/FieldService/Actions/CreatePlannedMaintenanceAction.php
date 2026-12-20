<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\PlannedMaintenanceData;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\Support\Actions\BaseAction;

class CreatePlannedMaintenanceAction extends BaseAction
{
    public function execute(PlannedMaintenanceData $data): PlannedMaintenance
    {
        $model = new PlannedMaintenance;
        $model->fill($data->getUpdateData($model));
        $model->created_by = auth()->id();
        $model->save();

        return $model;
    }
}
