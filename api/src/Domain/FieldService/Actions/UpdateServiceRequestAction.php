<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\ServiceRequestData;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Support\ServiceRequestActivity;
use Domain\Support\Actions\BaseAction;

class UpdateServiceRequestAction extends BaseAction
{
    public function execute(ServiceRequest $model, ServiceRequestData $data): ServiceRequest
    {
        $before = $this->snapshot($model);
        $model->fill($data->getUpdateData($model));
        $changes = $this->changes($before, $this->snapshot($model));
        $model->save();

        if ($changes !== []) {
            ServiceRequestActivity::record($model, 'updated', ['changes' => $changes]);
        }

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ServiceRequest $model): array
    {
        return [
            'title' => $model->title,
            'description' => $model->description,
            'customer_id' => $model->customer_id,
            'service_site_id' => $model->service_site_id,
            'reporter_name' => $model->reporter_name,
            'reporter_email' => $model->reporter_email,
            'reporter_phone' => $model->reporter_phone,
            'channel' => $model->channel?->value,
            'internal_notes' => $model->internal_notes,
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
            if ($value != $next) {
                $changes[$key] = ['from' => $value, 'to' => $next];
            }
        }

        return $changes;
    }
}
