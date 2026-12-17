<?php

namespace Domain\FieldService\Models;

use Domain\Employees\Models\Employee;
use Domain\FieldService\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderTask extends Model
{
    /** {@inheritdoc} */
    protected $fillable = [
        'work_order_id',
        'service_visit_id',
        'title',
        'description',
        'status',
        'sort_order',
        'completed_by',
        'completed_at',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'work_order_id' => 'integer',
        'service_visit_id' => 'integer',
        'status' => TaskStatus::class,
        'sort_order' => 'integer',
        'completed_by' => 'integer',
        'completed_at' => 'datetime',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(ServiceVisit::class, 'service_visit_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'completed_by');
    }
}
