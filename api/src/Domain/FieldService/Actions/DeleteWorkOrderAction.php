<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\Support\Actions\BaseAction;
use Illuminate\Validation\ValidationException;

class DeleteWorkOrderAction extends BaseAction
{
    public function execute(WorkOrder $model): bool
    {
        if ($model->status !== WorkOrderStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => __('field_service.draft_only'),
            ]);
        }

        WorkOrderActivity::record($model, 'deleted', ['number' => $model->number]);

        return (bool) $model->delete();
    }
}
