<?php

namespace Domain\FieldService\Helpers;

use Domain\Support\Helpers\BaseHelper;
use Spatie\QueryBuilder\AllowedFilter;

class ServiceRequestHelper extends BaseHelper
{
    public static function searchable(): array
    {
        return [
            'reference',
            'title',
            'description',
            'reporter_name',
            'reporter_email',
            'customer' => ['name'],
            'serviceSite' => ['name', 'city'],
        ];
    }

    public static function sortable(): array
    {
        return array_merge(parent::sortable(), [
            'reference',
            'title',
            'status',
            'channel',
            'received_at',
        ]);
    }

    public static function filterable(): array
    {
        return array_merge(parent::filterable(), [
            AllowedFilter::exact('status'),
            AllowedFilter::exact('channel'),
            AllowedFilter::exact('customer_id'),
            AllowedFilter::exact('service_site_id'),
            AllowedFilter::scope('customer_name'),
        ]);
    }

    public static function relations(): array
    {
        return [
            'customer',
            'serviceSite',
            'workOrders',
        ];
    }
}
