<?php

namespace Application\API\FieldService\Resources;

use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\WorkOrder;
use Domain\Support\Http\Resources\BaseResource;
use Illuminate\Http\Request;

/** @property-read PlannedMaintenance $resource */
class PlannedMaintenanceResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $record = $this->resource;
        $workOrders = $record->relationLoaded('workOrders') ? $record->workOrders : collect();

        return $this->withAttributes([
            'title',
            'description',
            'customer_id',
            'service_site_id',
            'notes',
            'created_by',
        ], [
            'planned_date' => $record->planned_date?->toDateString(),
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
            'work_orders' => $workOrders->map(fn (WorkOrder $workOrder): array => [
                'id' => $workOrder->id,
                'number' => $workOrder->number,
                'title' => $workOrder->title,
                'status' => $workOrder->status?->value,
                'priority' => $workOrder->priority?->value,
            ])->values()->all(),
            'has_work_order' => $workOrders->isNotEmpty(),
            'work_order_numbers' => $workOrders->pluck('number')->filter()->implode(', '),
        ]);
    }
}
