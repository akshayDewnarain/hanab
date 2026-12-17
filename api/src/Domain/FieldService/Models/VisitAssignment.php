<?php

namespace Domain\FieldService\Models;

use Domain\Employees\Models\Employee;
use Domain\FieldService\Enums\AssignmentRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitAssignment extends Model
{
    /** {@inheritdoc} */
    protected $fillable = [
        'service_visit_id',
        'employee_id',
        'role',
        'assigned_at',
        'accepted_at',
        'removed_at',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'service_visit_id' => 'integer',
        'employee_id' => 'integer',
        'role' => AssignmentRole::class,
        'assigned_at' => 'datetime',
        'accepted_at' => 'datetime',
        'removed_at' => 'datetime',
    ];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(ServiceVisit::class, 'service_visit_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function isActive(): bool
    {
        return $this->removed_at === null;
    }
}
