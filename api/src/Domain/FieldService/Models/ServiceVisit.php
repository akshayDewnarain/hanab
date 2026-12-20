<?php

namespace Domain\FieldService\Models;

use Domain\FieldService\Enums\VisitStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceVisit extends Model
{
    /** {@inheritdoc} */
    protected $fillable = [
        'work_order_id',
        'status',
        'planned_start',
        'planned_end',
        'actual_start',
        'actual_end',
        'notes',
        'completion_notes',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'work_order_id' => 'integer',
        'status' => VisitStatus::class,
        'planned_start' => 'datetime',
        'planned_end' => 'datetime',
        'actual_start' => 'datetime',
        'actual_end' => 'datetime',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(VisitAssignment::class)->orderBy('id');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(WorkOrderFinding::class, 'service_visit_id')->orderBy('id');
    }

    public function activeAssignments(): HasMany
    {
        return $this->assignments()->whereNull('removed_at');
    }

    public function isClosed(): bool
    {
        return $this->status instanceof VisitStatus && $this->status->isClosed();
    }
}
