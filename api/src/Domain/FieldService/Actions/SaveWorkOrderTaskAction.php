<?php

namespace Domain\FieldService\Actions;

use Domain\Auth\Models\User;
use Domain\FieldService\Enums\TaskStatus;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderTask;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Actions\BaseAction;

class SaveWorkOrderTaskAction extends BaseAction
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function execute(WorkOrder $workOrder, array $attributes, ?WorkOrderTask $task = null): WorkOrderTask
    {
        WorkOrderGuard::open($workOrder);
        $created = $task === null;
        $task ??= new WorkOrderTask([
            'work_order_id' => $workOrder->id,
            'status' => TaskStatus::Open,
            'sort_order' => ((int) $workOrder->tasks()->max('sort_order')) + 1,
        ]);

        abort_unless($task->work_order_id === $workOrder->id, 404);
        $this->assertVisit($workOrder, $attributes['service_visit_id'] ?? $task->service_visit_id);

        $task->fill([
            'title' => $attributes['title'] ?? $task->title,
            'description' => array_key_exists('description', $attributes) ? $attributes['description'] : $task->description,
            'service_visit_id' => array_key_exists('service_visit_id', $attributes) ? $attributes['service_visit_id'] : $task->service_visit_id,
            'sort_order' => $attributes['sort_order'] ?? $task->sort_order,
        ]);
        $task->save();

        if ($created) {
            WorkOrderActivity::record($workOrder, 'task_added', [
                'task_id' => $task->id,
                'title' => $task->title,
            ]);
        }

        return $task;
    }

    public function complete(WorkOrder $workOrder, WorkOrderTask $task, ?User $actor): WorkOrderTask
    {
        WorkOrderGuard::open($workOrder);
        abort_unless($task->work_order_id === $workOrder->id, 404);

        if ($task->status !== TaskStatus::Completed) {
            $task->status = TaskStatus::Completed;
            $task->completed_at = now();
            $employeeId = $actor?->employee_id;
            if (is_int($employeeId) && $employeeId > 0) {
                $task->completed_by = $employeeId;
            }
            $task->save();
            WorkOrderActivity::record($workOrder, 'task_completed', [
                'task_id' => $task->id,
                'title' => $task->title,
                'employee_id' => $task->completed_by,
            ]);
        }

        return $task;
    }

    public function delete(WorkOrder $workOrder, WorkOrderTask $task): void
    {
        WorkOrderGuard::open($workOrder);
        abort_unless($task->work_order_id === $workOrder->id, 404);
        $title = $task->title;
        $id = $task->id;
        $task->delete();
        WorkOrderActivity::record($workOrder, 'task_removed', [
            'task_id' => $id,
            'title' => $title,
        ]);
    }

    private function assertVisit(WorkOrder $workOrder, mixed $visitId): void
    {
        if ($visitId === null || $visitId === '') {
            return;
        }

        abort_unless(
            $workOrder->visits()->whereKey($visitId)->exists(),
            422,
        );
    }
}
