<?php

namespace Domain\FieldService\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderMaterial extends Model
{
    /** {@inheritdoc} */
    protected $fillable = [
        'work_order_id',
        'service_visit_id',
        'name',
        'unit',
        'planned_quantity',
        'used_quantity',
        'notes',
        'catalog_reference',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'work_order_id' => 'integer',
        'service_visit_id' => 'integer',
        'planned_quantity' => 'decimal:2',
        'used_quantity' => 'decimal:2',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(ServiceVisit::class, 'service_visit_id');
    }
}
