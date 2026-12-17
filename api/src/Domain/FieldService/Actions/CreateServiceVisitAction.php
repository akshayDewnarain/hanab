<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Enums\VisitStatus;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Actions\BaseAction;

class CreateServiceVisitAction extends BaseAction
{
    /**
     * @param  array{planned_start: string, planned_end: string, notes?: string|null}  $attributes
     */
    public function execute(WorkOrder $workOrder, array $attributes): ServiceVisit
    {
        WorkOrderGuard::open($workOrder);

        $visit = $workOrder->visits()->create([
            'status' => VisitStatus::Scheduled,
            'planned_start' => $attributes['planned_start'],
            'planned_end' => $attributes['planned_end'],
            'notes' => $attributes['notes'] ?? null,
        ]);

        WorkOrderActivity::record($workOrder, 'visit_scheduled', [
            'visit_id' => $visit->id,
            'planned_start' => $visit->planned_start?->utc()->toIso8601String(),
            'planned_end' => $visit->planned_end?->utc()->toIso8601String(),
        ]);

        return $visit;
    }
}
