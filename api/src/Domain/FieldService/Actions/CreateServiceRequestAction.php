<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\ServiceRequestData;
use Domain\FieldService\Enums\ServiceRequestStatus;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Support\ServiceRequestActivity;
use Domain\FieldService\Support\ServiceRequestNumber;
use Domain\Support\Actions\BaseAction;

class CreateServiceRequestAction extends BaseAction
{
    public function execute(ServiceRequestData $data): ServiceRequest
    {
        $model = new ServiceRequest;
        $model->fill($data->getUpdateData($model));
        $model->reference = ServiceRequestNumber::next();
        $model->status = ServiceRequestStatus::New;
        $model->created_by = auth()->id();
        $model->save();

        ServiceRequestActivity::record($model, 'registered', [
            'reference' => $model->reference,
            'title' => $model->title,
            'customer_id' => $model->customer_id,
            'service_site_id' => $model->service_site_id,
            'channel' => $model->channel?->value,
        ]);

        return $model;
    }
}
