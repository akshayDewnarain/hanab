<?php

namespace Domain\FieldService\Models;

use Domain\Auth\Models\User;
use Domain\FieldService\Database\Factories\ServiceRequestFactory;
use Domain\FieldService\Enums\ServiceRequestChannel;
use Domain\FieldService\Enums\ServiceRequestPreferredWindow;
use Domain\FieldService\Enums\ServiceRequestStatus;
use Domain\FieldService\Enums\ServiceRequestType;
use Domain\FieldService\QueryBuilders\ServiceRequestQueryBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

#[UseEloquentBuilder(ServiceRequestQueryBuilder::class)]
class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory;

    /** {@inheritdoc} */
    protected $fillable = [
        'reference',
        'title',
        'description',
        'customer_id',
        'service_site_id',
        'reporter_name',
        'reporter_email',
        'reporter_phone',
        'channel',
        'request_type',
        'preferred_service_date',
        'preferred_time_window',
        'received_at',
        'status',
        'internal_notes',
        'resolution',
        'handled_at',
        'created_by',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'customer_id' => 'integer',
        'service_site_id' => 'integer',
        'created_by' => 'integer',
        'channel' => ServiceRequestChannel::class,
        'request_type' => ServiceRequestType::class,
        'preferred_service_date' => 'date',
        'preferred_time_window' => ServiceRequestPreferredWindow::class,
        'status' => ServiceRequestStatus::class,
        'received_at' => 'datetime',
        'handled_at' => 'datetime',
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

    public function customerUpdates(): HasMany
    {
        return $this->hasMany(ServiceRequestCustomerUpdate::class)->orderBy('id');
    }

    public function workOrders(): BelongsToMany
    {
        return $this->belongsToMany(WorkOrder::class, 'service_request_work_order')
            ->withPivot(['linked_by'])
            ->withTimestamps()
            ->orderBy('service_request_work_order.id');
    }

    public function isHandled(): bool
    {
        return $this->status instanceof ServiceRequestStatus && $this->status->isHandled();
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

    protected static function newFactory(): ServiceRequestFactory
    {
        return ServiceRequestFactory::new();
    }
}
