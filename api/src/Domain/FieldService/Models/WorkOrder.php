<?php

namespace Domain\FieldService\Models;

use Domain\Auth\Models\User;
use Domain\FieldService\Database\Factories\WorkOrderFactory;
use Domain\FieldService\Enums\WorkOrderPriority;
use Domain\FieldService\Enums\WorkOrderSource;
use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Enums\WorkOrderType;
use Domain\FieldService\QueryBuilders\WorkOrderQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[UseEloquentBuilder(WorkOrderQueryBuilder::class)]
class WorkOrder extends Model implements HasMedia
{
    /** @use HasFactory<WorkOrderFactory> */
    use HasFactory;

    use InteractsWithMedia;

    /** {@inheritdoc} */
    protected $fillable = [
        'number',
        'title',
        'description',
        'customer_id',
        'service_site_id',
        'contact_name',
        'contact_email',
        'contact_phone',
        'customer_reference',
        'type',
        'priority',
        'status',
        'source',
        'requested_date',
        'due_date',
        'completed_at',
        'resolution',
        'created_by',
        'customer_name',
        'site_name',
        'site_street',
        'site_postal_code',
        'site_city',
        'site_country',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'customer_id' => 'integer',
        'service_site_id' => 'integer',
        'created_by' => 'integer',
        'type' => WorkOrderType::class,
        'priority' => WorkOrderPriority::class,
        'status' => WorkOrderStatus::class,
        'source' => WorkOrderSource::class,
        'requested_date' => 'date',
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments')
            ->useDisk('local');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function serviceSite(): BelongsTo
    {
        return $this->belongsTo(ServiceSite::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(ServiceVisit::class)->orderBy('planned_start')->orderBy('id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkOrderTask::class)->orderBy('sort_order')->orderBy('id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(WorkOrderMaterial::class)->orderBy('id');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(WorkOrderFinding::class)->orderBy('id');
    }

    public function serviceRequests(): BelongsToMany
    {
        return $this->belongsToMany(ServiceRequest::class, 'service_request_work_order')
            ->withTimestamps();
    }

    public function plannedMaintenances(): BelongsToMany
    {
        return $this->belongsToMany(PlannedMaintenance::class, 'planned_maintenance_work_order')
            ->withTimestamps();
    }

    public function isClosed(): bool
    {
        return $this->status instanceof WorkOrderStatus && $this->status->isClosed();
    }

    public function rememberLocation(): void
    {
        if ($this->isClosed() && filled($this->customer_name)) {
            return;
        }

        $this->loadMissing(['customer', 'serviceSite']);
        $this->customer_name = $this->customer?->name;
        $this->site_name = $this->serviceSite?->name;
        $this->site_street = $this->serviceSite?->street;
        $this->site_postal_code = $this->serviceSite?->postal_code;
        $this->site_city = $this->serviceSite?->city;
        $this->site_country = $this->serviceSite?->country;
    }

    /**
     * @param  array<int|string>|string|null  $value
     */
    public function scopeCustomerName(Builder $query, mixed $value): Builder
    {
        return $this->whereRelatedName($query, 'customer', $value);
    }

    /**
     * @param  array<int|string>|string|null  $value
     */
    public function scopeServiceSiteName(Builder $query, mixed $value): Builder
    {
        return $this->whereRelatedName($query, 'serviceSite', $value);
    }

    /**
     * @param  array<int|string>|string|null  $value
     */
    private function whereRelatedName(Builder $query, string $relation, mixed $value): Builder
    {
        $terms = collect(Arr::wrap($value))
            ->map(fn (mixed $term): string => trim((string) $term))
            ->filter()
            ->values();

        if ($terms->isEmpty()) {
            return $query;
        }

        return $query->whereHas($relation, function (Builder $related) use ($terms): void {
            $related->where(function (Builder $inner) use ($terms): void {
                foreach ($terms as $term) {
                    $inner->orWhere('name', 'LIKE', '%'.str_replace(' ', '%', $term).'%');
                }
            });
        });
    }

    protected static function newFactory(): WorkOrderFactory
    {
        return WorkOrderFactory::new();
    }
}
