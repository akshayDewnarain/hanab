<?php

namespace Application\API\FieldService\Resources;

use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceRequestCustomerUpdate;
use Domain\Support\Http\Resources\BaseResource;
use Illuminate\Http\Request;

/** @property-read ServiceRequest $resource */
class PortalServiceRequestResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $record = $this->resource;

        return $this->withAttributes([
            'reference',
            'title',
            'description',
            'reporter_name',
            'reporter_email',
            'reporter_phone',
            'received_at',
            'preferred_service_date',
        ], [
            'status' => $record->status?->value,
            'request_type' => $record->request_type?->value,
            'preferred_time_window' => $record->preferred_time_window?->value,
            'customer' => $record->relationLoaded('customer') && $record->customer ? [
                'id' => $record->customer->id,
                'name' => $record->customer->name,
            ] : null,
            'customer_updates' => $record->relationLoaded('customerUpdates')
                ? $record->customerUpdates->map(fn (ServiceRequestCustomerUpdate $update): array => [
                    'id' => $update->id,
                    'message' => $update->message,
                    'created_at' => $update->created_at?->utc()->toIso8601String(),
                ])->values()->all()
                : [],
            'service_site' => $record->relationLoaded('serviceSite') && $record->serviceSite ? [
                'id' => $record->serviceSite->id,
                'name' => $record->serviceSite->name,
                'street' => $record->serviceSite->street,
                'postal_code' => $record->serviceSite->postal_code,
                'city' => $record->serviceSite->city,
                'country' => $record->serviceSite->country,
            ] : null,
        ]);
    }
}
