<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderMaterial;
use Domain\FieldService\Support\WorkOrderActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Actions\BaseAction;

class SaveWorkOrderMaterialAction extends BaseAction
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function execute(WorkOrder $workOrder, array $attributes, ?WorkOrderMaterial $material = null): WorkOrderMaterial
    {
        WorkOrderGuard::open($workOrder);
        $created = $material === null;
        $material ??= new WorkOrderMaterial([
            'work_order_id' => $workOrder->id,
            'unit' => 'stuks',
            'planned_quantity' => 0,
            'used_quantity' => 0,
        ]);

        abort_unless($material->work_order_id === $workOrder->id, 404);
        $visitId = array_key_exists('service_visit_id', $attributes) ? $attributes['service_visit_id'] : $material->service_visit_id;
        if ($visitId) {
            abort_unless($workOrder->visits()->whereKey($visitId)->exists(), 422);
        }

        $material->fill([
            'name' => $attributes['name'] ?? $material->name,
            'unit' => $attributes['unit'] ?? $material->unit,
            'planned_quantity' => $attributes['planned_quantity'] ?? $material->planned_quantity,
            'used_quantity' => $attributes['used_quantity'] ?? $material->used_quantity,
            'notes' => array_key_exists('notes', $attributes) ? $attributes['notes'] : $material->notes,
            'catalog_reference' => array_key_exists('catalog_reference', $attributes) ? $attributes['catalog_reference'] : $material->catalog_reference,
            'service_visit_id' => $visitId ?: null,
        ]);
        $material->save();

        WorkOrderActivity::record($workOrder, $created ? 'material_added' : 'material_updated', [
            'material_id' => $material->id,
            'name' => $material->name,
            'planned_quantity' => $material->planned_quantity,
            'used_quantity' => $material->used_quantity,
            'unit' => $material->unit,
        ]);

        return $material;
    }

    public function delete(WorkOrder $workOrder, WorkOrderMaterial $material): void
    {
        WorkOrderGuard::open($workOrder);
        abort_unless($material->work_order_id === $workOrder->id, 404);
        $name = $material->name;
        $id = $material->id;
        $material->delete();
        WorkOrderActivity::record($workOrder, 'material_removed', [
            'material_id' => $id,
            'name' => $name,
        ]);
    }
}
