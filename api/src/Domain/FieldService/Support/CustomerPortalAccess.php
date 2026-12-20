<?php

namespace Domain\FieldService\Support;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\CustomerMembership;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class CustomerPortalAccess
{
    public static function membership(User $user): CustomerMembership
    {
        abort_unless($user->can('access customer portal'), 403);

        $membership = $user->customerMembership()
            ->with(['customer', 'serviceSites'])
            ->first();

        abort_unless($membership instanceof CustomerMembership, 403);
        abort_unless($membership->customer !== null && $membership->customer->is_active, 403);

        return $membership;
    }

    /**
     * @return Collection<int, ServiceSite>
     */
    public static function sites(CustomerMembership $membership): Collection
    {
        if ($membership->isCustomerManager()) {
            return $membership->customer
                ->serviceSites()
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        return $membership->serviceSites()
            ->where('service_sites.customer_id', $membership->customer_id)
            ->where('service_sites.is_active', true)
            ->orderBy('service_sites.name')
            ->get();
    }

    public static function canUseSite(CustomerMembership $membership, int $siteId): bool
    {
        return self::sites($membership)->contains(
            fn (ServiceSite $site): bool => (int) $site->id === $siteId,
        );
    }

    /**
     * @return Builder<ServiceRequest>
     */
    public static function requests(CustomerMembership $membership): Builder
    {
        $query = ServiceRequest::query()->where('customer_id', $membership->customer_id);

        if ($membership->isReporter()) {
            $query->where('created_by', $membership->user_id);
        }

        return $query;
    }
}
