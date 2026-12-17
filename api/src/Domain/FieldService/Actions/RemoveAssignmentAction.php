<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Models\VisitAssignment;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Actions\BaseAction;

class RemoveAssignmentAction extends BaseAction
{
    public function execute(WorkOrder $workOrder, VisitAssignment $assignment): VisitAssignment
    {
        WorkOrderGuard::open($workOrder);
        $assignment->loadMissing('visit');
        abort_unless($assignment->visit?->work_order_id === $workOrder->id, 404);

        if ($assignment->removed_at === null) {
            $assignment->removed_at = now();
            $assignment->save();
            WorkOrderActivity::record($workOrder, 'employee_removed', [
                'visit_id' => $assignment->service_visit_id,
                'employee_id' => $assignment->employee_id,
            ]);
        }

        return $assignment;
    }
}
