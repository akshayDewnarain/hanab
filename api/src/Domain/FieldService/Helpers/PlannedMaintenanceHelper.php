<?php

namespace Domain\FieldService\Helpers;

use Domain\Support\Helpers\BaseHelper;
use Spatie\QueryBuilder\AllowedFilter;

class PlannedMaintenanceHelper extends BaseHelper
{
    public static function searchable(): array
    {
        return [
            'title',
            'description',
            'notes',
            'customer' => ['name'],
            'serviceSite' => ['name', 'city'],
        ];
    }

    public static function sortable(): array
    {
        return array_merge(parent::sortable(), [
            'title',
            'planned_date',
        ]);
    }

    public static function filterable(): array
    {
        return array_merge(parent::filterable(), [
            AllowedFilter::exact('customer_id'),
            AllowedFilter::exact('service_site_id'),
            AllowedFilter::scope('customer_name'),
            AllowedFilter::scope('service_site_name'),
            AllowedFilter::scope('planned_date_between'),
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
