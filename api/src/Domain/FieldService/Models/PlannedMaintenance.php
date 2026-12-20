<?php

namespace Domain\FieldService\Models;

use Domain\Auth\Models\User;
use Domain\FieldService\Database\Factories\PlannedMaintenanceFactory;
use Domain\FieldService\QueryBuilders\PlannedMaintenanceQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Arr;

#[UseEloquentBuilder(PlannedMaintenanceQueryBuilder::class)]
class PlannedMaintenance extends Model
{
    /** @use HasFactory<PlannedMaintenanceFactory> */
    use HasFactory;

    /** {@inheritdoc} */
    protected $fillable = [
        'customer_id',
        'service_site_id',
        'title',
        'description',
        'planned_date',
        'notes',
        'created_by',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'customer_id' => 'integer',
        'service_site_id' => 'integer',
        'created_by' => 'integer',
        'planned_date' => 'date',
    ];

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

    public function workOrders(): BelongsToMany
    {
        return $this->belongsToMany(WorkOrder::class, 'planned_maintenance_work_order')
            ->withPivot(['linked_by'])
            ->withTimestamps()
            ->orderBy('planned_maintenance_work_order.id');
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

    protected static function newFactory(): PlannedMaintenanceFactory
    {
        return PlannedMaintenanceFactory::new();
    }
}
