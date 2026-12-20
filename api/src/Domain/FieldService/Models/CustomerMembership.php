<?php

namespace Domain\FieldService\Models;

use Domain\Auth\Models\User;
use Domain\FieldService\Enums\CustomerPortalAccessLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Validation\ValidationException;

class CustomerMembership extends Model
{
    /** {@inheritdoc} */
    protected $fillable = [
        'user_id',
        'customer_id',
        'access_level',
    ];

    /** {@inheritdoc} */
    protected $casts = [
        'user_id' => 'integer',
        'customer_id' => 'integer',
        'access_level' => CustomerPortalAccessLevel::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function serviceSites(): BelongsToMany
    {
        return $this->belongsToMany(ServiceSite::class, 'customer_membership_service_site')
            ->withTimestamps();
    }

    public function isCustomerManager(): bool
    {
        return $this->access_level instanceof CustomerPortalAccessLevel
            && $this->access_level->isCustomerManager();
    }

    public function isReporter(): bool
    {
        return $this->access_level instanceof CustomerPortalAccessLevel
            && $this->access_level->isReporter();
    }

    /**
     * @param  list<int>  $siteIds
     */
    public function syncAuthorizedSites(array $siteIds): void
    {
        $siteIds = array_values(array_unique(array_map('intval', $siteIds)));

        if ($siteIds === []) {
            $this->serviceSites()->sync([]);

            return;
        }

        $owned = ServiceSite::query()
            ->where('customer_id', $this->customer_id)
            ->whereIn('id', $siteIds)
            ->pluck('id')
            ->all();

        if (count($owned) !== count($siteIds)) {
            throw ValidationException::withMessages([
                'service_site_id' => __('field_service.portal_site_mismatch'),
            ]);
        }

        $this->serviceSites()->sync($owned);
    }
}
