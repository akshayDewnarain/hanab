<?php

namespace Application\API\FieldService\Resources;

use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceRequestCustomerUpdate;
use Domain\FieldService\Models\WorkOrder;
use Domain\Support\Http\Resources\BaseResource;
use Illuminate\Http\Request;

/** @property-read ServiceRequest $resource */
class ServiceRequestResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $record = $this->resource;

        return $this->withAttributes([
            'reference',
            'title',
            'description',
            'customer_id',
            'service_site_id',
            'reporter_name',
            'reporter_email',
            'reporter_phone',
            'internal_notes',
            'resolution',
            'created_by',
            'received_at',
            'handled_at',
            'preferred_service_date',
        ], [
            'channel' => $record->channel?->value,
            'request_type' => $record->request_type?->value,
            'preferred_time_window' => $record->preferred_time_window?->value,
            'status' => $record->status?->value,
            'customer' => $record->relationLoaded('customer') && $record->customer ? [
                'id' => $record->customer->id,
                'name' => $record->customer->name,
            ] : null,
            'service_site' => $record->relationLoaded('serviceSite') && $record->serviceSite ? [
                'id' => $record->serviceSite->id,
                'name' => $record->serviceSite->name,
                'street' => $record->serviceSite->street,
                'postal_code' => $record->serviceSite->postal_code,
                'city' => $record->serviceSite->city,
                'country' => $record->serviceSite->country,
            ] : null,
            'work_orders' => $record->relationLoaded('workOrders')
                ? $record->workOrders->map(fn (WorkOrder $workOrder): array => [
                    'id' => $workOrder->id,
                    'number' => $workOrder->number,
                    'title' => $workOrder->title,
                    'status' => $workOrder->status?->value,
                    'priority' => $workOrder->priority?->value,
                ])->values()->all()
                : [],
            'customer_updates' => $record->relationLoaded('customerUpdates')
                ? $record->customerUpdates->map(fn (ServiceRequestCustomerUpdate $update): array => [
                    'id' => $update->id,
                    'message' => $update->message,
                    'created_at' => $update->created_at?->utc()->toIso8601String(),
                    'author_name' => $update->relationLoaded('author') ? $update->author?->name : null,
                ])->values()->all()
                : [],
            'allowed_transitions' => array_map(
                fn ($status) => $status->value,
                $record->status?->transitions() ?? [],
            ),
        ]);
    }
}
