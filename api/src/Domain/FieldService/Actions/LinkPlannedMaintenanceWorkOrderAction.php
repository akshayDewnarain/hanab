<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\WorkOrder;
use Domain\Support\Actions\BaseAction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LinkPlannedMaintenanceWorkOrderAction extends BaseAction
{
    public function execute(PlannedMaintenance $plannedMaintenance, WorkOrder $workOrder): PlannedMaintenance
    {
        return DB::transaction(function () use ($plannedMaintenance, $workOrder): PlannedMaintenance {
            /** @var PlannedMaintenance $locked */
            $locked = PlannedMaintenance::query()->whereKey($plannedMaintenance->getKey())->lockForUpdate()->firstOrFail();

            if ($workOrder->customer_id !== $locked->customer_id || $workOrder->service_site_id !== $locked->service_site_id) {
                throw ValidationException::withMessages([
                    'work_order_id' => __('field_service.maintenance_context'),
                ]);
            }

            $alreadyLinked = $locked->workOrders()->whereKey($workOrder->getKey())->exists();
            if (! $alreadyLinked) {
                try {
                    $locked->workOrders()->attach($workOrder->getKey(), [
                        'linked_by' => auth()->id(),
                    ]);
                } catch (UniqueConstraintViolationException) {
                    return $locked;
                }
            }

            return $locked;
        });
    }
}
