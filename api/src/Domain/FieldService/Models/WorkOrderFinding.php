<?php

namespace Domain\FieldService\Models;

use Domain\Auth\Models\User;
use Domain\FieldService\Database\Factories\WorkOrderFindingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderFinding extends Model
{
    /** @use HasFactory<WorkOrderFindingFactory> */
    use HasFactory;

    /** {@inheritdoc} */
    protected $fillable = [
        'work_order_id',
        'service_visit_id',
        'title',
        'description',
        'created_by',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'work_order_id' => 'integer',
        'service_visit_id' => 'integer',
        'created_by' => 'integer',
    ];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(ServiceVisit::class, 'service_visit_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected static function newFactory(): WorkOrderFindingFactory
    {
        return WorkOrderFindingFactory::new();
    }
}
