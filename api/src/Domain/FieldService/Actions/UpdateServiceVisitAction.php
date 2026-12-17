<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Actions\BaseAction;
use Illuminate\Validation\ValidationException;

class UpdateServiceVisitAction extends BaseAction
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function execute(WorkOrder $workOrder, ServiceVisit $visit, array $attributes): ServiceVisit
    {
        WorkOrderGuard::open($workOrder);
        WorkOrderGuard::visit($workOrder, $visit);

        if ($visit->isClosed()) {
            throw ValidationException::withMessages([
                'visit' => __('field_service.visit_closed'),
            ]);
        }

        $previousStart = $visit->planned_start?->utc()->toIso8601String();
        $previousEnd = $visit->planned_end?->utc()->toIso8601String();
        $visit->fill([
            'planned_start' => $attributes['planned_start'] ?? $visit->planned_start,
            'planned_end' => $attributes['planned_end'] ?? $visit->planned_end,
            'actual_start' => array_key_exists('actual_start', $attributes) ? $attributes['actual_start'] : $visit->actual_start,
            'actual_end' => array_key_exists('actual_end', $attributes) ? $attributes['actual_end'] : $visit->actual_end,
            'notes' => array_key_exists('notes', $attributes) ? $attributes['notes'] : $visit->notes,
            'completion_notes' => array_key_exists('completion_notes', $attributes) ? $attributes['completion_notes'] : $visit->completion_notes,
        ]);
        $visit->save();

        $start = $visit->planned_start?->utc()->toIso8601String();
        $end = $visit->planned_end?->utc()->toIso8601String();
        if ($start !== $previousStart || $end !== $previousEnd) {
            WorkOrderActivity::record($workOrder, 'visit_rescheduled', [
                'visit_id' => $visit->id,
                'planned_start' => $start,
                'planned_end' => $end,
            ]);
        }

        return $visit;
    }
}
