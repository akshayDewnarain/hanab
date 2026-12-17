<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\WorkOrderData;
use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderNumber;
use Domain\Support\Actions\BaseAction;

class CreateWorkOrderAction extends BaseAction
{
    public function execute(WorkOrderData $data): WorkOrder
    {
        $model = new WorkOrder;
        $model->fill($data->getUpdateData($model));
        $model->number = WorkOrderNumber::next();
        $model->status = WorkOrderStatus::Draft;
        $model->created_by = auth()->id();
        $model->save();
        $model->rememberLocation();
        $model->save();

        WorkOrderActivity::record($model, 'created', [
            'number' => $model->number,
            'title' => $model->title,
            'customer_id' => $model->customer_id,
            'service_site_id' => $model->service_site_id,
        ]);

        return $model;
    }
}
