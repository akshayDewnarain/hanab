<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Enums\VisitStatus;
use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Actions\BaseAction;
use Illuminate\Validation\ValidationException;

class TransitionServiceVisitAction extends BaseAction
{
    public function execute(WorkOrder $workOrder, ServiceVisit $visit, VisitStatus $status, ?string $completionNotes = null): ServiceVisit
    {
        WorkOrderGuard::open($workOrder);
        WorkOrderGuard::visit($workOrder, $visit);

        if (! $visit->status->allows($status)) {
            throw ValidationException::withMessages([
                'status' => __('field_service.invalid_transition'),
            ]);
        }

        if ($status === VisitStatus::InProgress && $visit->actual_start === null) {
            $visit->actual_start = now();
        }

        if ($status === VisitStatus::Completed) {
            if ($visit->actual_end === null) {
                $visit->actual_end = now();
            }
            if (is_string($completionNotes) && trim($completionNotes) !== '') {
                $visit->completion_notes = trim($completionNotes);
            }
        }

        $visit->status = $status;
        $visit->save();

        $event = match ($status) {
            VisitStatus::InProgress => 'visit_started',
            VisitStatus::Completed => 'visit_completed',
            VisitStatus::Cancelled => 'visit_cancelled',
            default => 'visit_updated',
        };

        WorkOrderActivity::record($workOrder, $event, [
            'visit_id' => $visit->id,
            'status' => $status->value,
        ]);

        if ($status === VisitStatus::InProgress && in_array($workOrder->status, [
            WorkOrderStatus::Draft,
            WorkOrderStatus::Planned,
            WorkOrderStatus::OnHold,
        ], true)) {
            $from = $workOrder->status->value;
            $workOrder->status = WorkOrderStatus::InProgress;
            $workOrder->save();
            WorkOrderActivity::record($workOrder, 'status_changed', [
                'from' => $from,
                'to' => WorkOrderStatus::InProgress->value,
            ]);
        }

        return $visit;
    }
}
