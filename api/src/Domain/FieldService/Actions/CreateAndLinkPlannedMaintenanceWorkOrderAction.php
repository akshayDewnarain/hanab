<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\WorkOrderData;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\WorkOrder;
use Domain\Support\Actions\BaseAction;
use Illuminate\Support\Facades\DB;

class CreateAndLinkPlannedMaintenanceWorkOrderAction extends BaseAction
{
    public function execute(PlannedMaintenance $plannedMaintenance, WorkOrderData $data): WorkOrder
    {
        return DB::transaction(function () use ($plannedMaintenance, $data): WorkOrder {
            /** @var PlannedMaintenance $locked */
            $locked = PlannedMaintenance::query()->whereKey($plannedMaintenance->getKey())->lockForUpdate()->firstOrFail();

            $workOrder = CreateWorkOrderAction::make()->execute($data);
            LinkPlannedMaintenanceWorkOrderAction::make()->execute($locked, $workOrder);

            return $workOrder;
        });
    }
}
