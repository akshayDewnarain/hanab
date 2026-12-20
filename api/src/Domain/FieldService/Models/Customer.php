<?php

namespace Domain\FieldService\Models;

use Domain\FieldService\Database\Factories\CustomerFactory;
use Domain\FieldService\QueryBuilders\CustomerQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[UseEloquentBuilder(CustomerQueryBuilder::class)]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    use LogsActivity;

    /** {@inheritdoc} */
    protected $fillable = [
        'name',
        'reference',
        'email',
        'phone',
        'is_active',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function serviceSites(): HasMany
    {
        return $this->hasMany(ServiceSite::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function plannedMaintenances(): HasMany
    {
        return $this->hasMany(PlannedMaintenance::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CustomerMembership::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('customers')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }
}
