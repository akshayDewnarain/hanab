<?php

namespace Domain\FieldService\Models;

use Domain\FieldService\Database\Factories\ServiceSiteFactory;
use Domain\FieldService\QueryBuilders\ServiceSiteQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

#[UseEloquentBuilder(ServiceSiteQueryBuilder::class)]
class ServiceSite extends Model
{
    /** @use HasFactory<ServiceSiteFactory> */
    use HasFactory;

    use LogsActivity;

    /** {@inheritdoc} */
    protected $fillable = [
        'customer_id',
        'name',
        'street',
        'postal_code',
        'city',
        'country',
        'instructions',
        'is_active',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'customer_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('service_sites')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected static function newFactory(): ServiceSiteFactory
    {
        return ServiceSiteFactory::new();
    }
}
