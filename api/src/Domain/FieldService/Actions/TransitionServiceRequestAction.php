<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Enums\ServiceRequestStatus;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Support\ServiceRequestActivity;
use Domain\Support\Actions\BaseAction;
use Illuminate\Validation\ValidationException;

class TransitionServiceRequestAction extends BaseAction
{
    public function execute(ServiceRequest $model, ServiceRequestStatus $status, ?string $resolution = null): ServiceRequest
    {
        $current = $model->status ?? ServiceRequestStatus::New;
        if (! $current->allows($status)) {
            throw ValidationException::withMessages([
                'status' => __('field_service.invalid_transition'),
            ]);
        }

        $model->status = $status;
        if ($status === ServiceRequestStatus::Handled) {
            $model->resolution = trim((string) $resolution);
            $model->handled_at = now();
        }
        $model->save();

        ServiceRequestActivity::record($model, $status === ServiceRequestStatus::Handled ? 'resolved' : 'reviewed', [
            'status' => $status->value,
            'resolution' => $model->resolution,
        ]);

        return $model;
    }
}
