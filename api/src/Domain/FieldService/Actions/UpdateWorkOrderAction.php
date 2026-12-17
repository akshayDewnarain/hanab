<?php

namespace Domain\FieldService\Actions;

use Carbon\CarbonInterface;
use Domain\FieldService\DataTransferObjects\WorkOrderData;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Actions\BaseAction;

class UpdateWorkOrderAction extends BaseAction
{
    public function execute(WorkOrder $model, WorkOrderData $data): WorkOrder
    {
        WorkOrderGuard::open($model);
        $before = $this->snapshot($model);
        $model->fill($data->getUpdateData($model));
        $model->rememberLocation();
        $model->save();
        $changes = $this->changes($before, $this->snapshot($model));

        if ($changes !== []) {
            WorkOrderActivity::record($model, 'updated', ['changes' => $changes]);
        }

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(WorkOrder $model): array
    {
        return [
            'title' => $model->title,
            'customer_id' => $model->customer_id,
            'service_site_id' => $model->service_site_id,
            'type' => $model->type?->value,
            'priority' => $model->priority?->value,
            'due_date' => $model->due_date?->toDateString(),
            'requested_date' => $model->requested_date?->toDateString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{from: mixed, to: mixed}>
     */
    private function changes(array $before, array $after): array
    {
        $changes = [];
        foreach ($before as $key => $value) {
            $next = $after[$key] ?? null;
            if ($value instanceof CarbonInterface) {
                $value = $value->toDateString();
            }
            if ($next instanceof CarbonInterface) {
                $next = $next->toDateString();
            }
            if ($value != $next) {
                $changes[$key] = ['from' => $value, 'to' => $next];
            }
        }

        return $changes;
    }
}
