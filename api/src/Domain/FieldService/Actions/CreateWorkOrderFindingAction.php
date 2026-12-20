<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\WorkOrderFindingData;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderFinding;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Actions\BaseAction;
use Illuminate\Validation\ValidationException;

class CreateWorkOrderFindingAction extends BaseAction
{
    public function execute(WorkOrder $workOrder, WorkOrderFindingData $data): WorkOrderFinding
    {
        WorkOrderGuard::open($workOrder);
        $this->assertVisit($workOrder, $data->service_visit_id);

        $finding = new WorkOrderFinding;
        $finding->fill($data->getUpdateData($finding));
        $finding->work_order_id = $workOrder->id;
        $finding->created_by = auth()->id();
        $finding->save();

        WorkOrderActivity::record($workOrder, 'finding_added', [
            'finding_id' => $finding->id,
            'title' => $finding->title,
            'service_visit_id' => $finding->service_visit_id,
        ]);

        return $finding;
    }

    private function assertVisit(WorkOrder $workOrder, mixed $visitId): void
    {
        if ($visitId === null || $visitId === '') {
            return;
        }

        if (! $workOrder->visits()->whereKey($visitId)->exists()) {
            throw ValidationException::withMessages([
                'service_visit_id' => __('field_service.visit_mismatch'),
            ]);
        }
    }
}
