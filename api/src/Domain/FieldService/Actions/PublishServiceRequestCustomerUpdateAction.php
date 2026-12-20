<?php

namespace Domain\FieldService\Actions;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceRequestCustomerUpdate;
use Domain\Support\Actions\BaseAction;

class PublishServiceRequestCustomerUpdateAction extends BaseAction
{
    public function execute(ServiceRequest $serviceRequest, User $author, string $message): ServiceRequestCustomerUpdate
    {
        $message = trim($message);
        $recent = $serviceRequest->customerUpdates()
            ->where('created_by', $author->id)
            ->where('message', $message)
            ->where('created_at', '>=', now()->subSeconds(10))
            ->latest('id')
            ->first();

        if ($recent instanceof ServiceRequestCustomerUpdate) {
            return $recent;
        }

        $update = new ServiceRequestCustomerUpdate([
            'service_request_id' => $serviceRequest->id,
            'message' => $message,
            'created_by' => $author->id,
        ]);
        $update->save();

        return $update;
    }
}
