<?php

namespace Domain\FieldService\Actions;

use Domain\Employees\Models\Employee;
use Domain\FieldService\Enums\AssignmentRole;
use Domain\FieldService\Models\ServiceVisit;
use Domain\FieldService\Models\VisitAssignment;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Actions\BaseAction;
use Illuminate\Validation\ValidationException;

class AssignEmployeeAction extends BaseAction
{
    public function execute(WorkOrder $workOrder, ServiceVisit $visit, Employee $employee, AssignmentRole $role): VisitAssignment
    {
        WorkOrderGuard::open($workOrder);
        WorkOrderGuard::visit($workOrder, $visit);

        if (! $employee->is_active) {
            throw ValidationException::withMessages([
                'employee_id' => __('field_service.inactive_employee'),
            ]);
        }

        $assignment = VisitAssignment::query()
            ->where('service_visit_id', $visit->id)
            ->where('employee_id', $employee->id)
            ->first();

        if ($assignment?->isActive()) {
            throw ValidationException::withMessages([
                'employee_id' => __('field_service.duplicate_assignment'),
            ]);
        }

        if ($assignment === null) {
            $assignment = new VisitAssignment([
                'service_visit_id' => $visit->id,
                'employee_id' => $employee->id,
            ]);
        }

        $assignment->fill([
            'role' => $role,
            'assigned_at' => now(),
            'accepted_at' => null,
            'removed_at' => null,
        ]);
        $assignment->save();

        WorkOrderActivity::record($workOrder, 'employee_assigned', [
            'visit_id' => $visit->id,
            'employee_id' => $employee->id,
            'role' => $role->value,
        ]);

        return $assignment;
    }
}
