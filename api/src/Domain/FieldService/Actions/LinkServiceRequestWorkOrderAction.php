<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\ServiceRequestActivity;
use Domain\Support\Actions\BaseAction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LinkServiceRequestWorkOrderAction extends BaseAction
{
    public function execute(ServiceRequest $serviceRequest, WorkOrder $workOrder): ServiceRequest
    {
        return DB::transaction(function () use ($serviceRequest, $workOrder): ServiceRequest {
            /** @var ServiceRequest $locked */
            $locked = ServiceRequest::query()->whereKey($serviceRequest->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isHandled()) {
                throw ValidationException::withMessages([
                    'service_request' => __('field_service.request_handled'),
                ]);
            }

            if ($workOrder->customer_id !== $locked->customer_id || ($locked->service_site_id !== null && $workOrder->service_site_id !== $locked->service_site_id)) {
                throw ValidationException::withMessages([
                    'work_order_id' => __('field_service.request_context'),
                ]);
            }

            $alreadyLinked = $locked->workOrders()->whereKey($workOrder->getKey())->exists();
            if (! $alreadyLinked) {
                try {
                    $locked->workOrders()->attach($workOrder->getKey(), [
                        'linked_by' => auth()->id(),
                    ]);
                } catch (UniqueConstraintViolationException) {
                    return $locked;
                }

                ServiceRequestActivity::record($locked, 'work_order_linked', [
                    'work_order_id' => $workOrder->getKey(),
                    'number' => $workOrder->number,
                ]);
            }

            return $locked;
        });
    }
}
