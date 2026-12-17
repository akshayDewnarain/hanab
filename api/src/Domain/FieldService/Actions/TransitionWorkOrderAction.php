<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\Support\Actions\BaseAction;
use Illuminate\Validation\ValidationException;

class TransitionWorkOrderAction extends BaseAction
{
    public function execute(WorkOrder $model, WorkOrderStatus $status, ?string $resolution = null): WorkOrder
    {
        if (! $model->status->allows($status)) {
            throw ValidationException::withMessages([
                'status' => __('field_service.invalid_transition'),
            ]);
        }

        $from = $model->status->value;
        if ($status->isClosed()) {
            $model->rememberLocation();
        }

        $model->status = $status;
        if ($status === WorkOrderStatus::Completed) {
            $model->completed_at = now();
            if (is_string($resolution) && trim($resolution) !== '') {
                $model->resolution = trim($resolution);
            }
        }
        $model->save();

        WorkOrderActivity::record($model, 'status_changed', [
            'from' => $from,
            'to' => $status->value,
        ]);

        if ($status === WorkOrderStatus::Completed) {
            WorkOrderActivity::record($model, 'completed', [
                'resolution' => $model->resolution,
            ]);
        }

        return $model;
    }
}
