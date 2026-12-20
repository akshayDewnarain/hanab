<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\WorkOrderData;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\WorkOrder;
use Domain\Support\Actions\BaseAction;
use Illuminate\Support\Facades\DB;

class CreateAndLinkServiceRequestWorkOrderAction extends BaseAction
{
    public function execute(ServiceRequest $serviceRequest, WorkOrderData $data): WorkOrder
    {
        return DB::transaction(function () use ($serviceRequest, $data): WorkOrder {
            /** @var ServiceRequest $locked */
            $locked = ServiceRequest::query()->whereKey($serviceRequest->getKey())->lockForUpdate()->firstOrFail();

            $workOrder = CreateWorkOrderAction::make()->execute($data);
            LinkServiceRequestWorkOrderAction::make()->execute($locked, $workOrder);

            return $workOrder;
        });
    }
}
