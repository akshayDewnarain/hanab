<?php

namespace Application\API\FieldService\Resources;

use Carbon\CarbonInterface;
use Domain\Auth\Models\User;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\WorkOrderFinding;
use Domain\Support\Http\Resources\BaseResource;
use Illuminate\Http\Request;

/** @property-read WorkOrderFinding $resource */
class WorkOrderFindingResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        $finding = $this->resource;
        $creator = $finding->relationLoaded('creator') ? $finding->creator : null;
        $visit = $finding->relationLoaded('visit') ? $finding->visit : null;

        return $this->withAttributes([
            'work_order_id',
            'service_visit_id',
            'title',
            'description',
            'created_by',
        ], [
            'created_by_name' => $creator instanceof User ? $creator->name : null,
            'created_at' => $this->iso($finding->created_at),
            'updated_at' => $this->iso($finding->updated_at),
            'visit' => $visit instanceof ServiceVisit ? [
                'id' => $visit->id,
                'planned_start' => $this->iso($visit->planned_start),
                'planned_end' => $this->iso($visit->planned_end),
                'status' => $visit->status?->value,
            ] : null,
        ]);
    }

    private function iso(mixed $value): ?string
    {
        return $value instanceof CarbonInterface ? $value->utc()->toIso8601String() : null;
    }
}
