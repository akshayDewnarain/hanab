<?php

namespace Domain\FieldService\Helpers;

use Domain\Support\Helpers\BaseHelper;
use Spatie\QueryBuilder\AllowedFilter;

class WorkOrderHelper extends BaseHelper
{
    public static function searchable(): array
    {
        return [
            'number',
            'title',
            'description',
            'customer_reference',
            'customer' => ['name'],
            'serviceSite' => ['name', 'city'],
        ];
    }

    public static function sortable(): array
    {
        return array_merge(parent::sortable(), [
            'number',
            'title',
            'status',
            'priority',
            'due_date',
            'requested_date',
        ]);
    }

    public static function filterable(): array
    {
        return array_merge(parent::filterable(), [
            AllowedFilter::exact('status'),
            AllowedFilter::exact('priority'),
            AllowedFilter::exact('type'),
            AllowedFilter::exact('customer_id'),
            AllowedFilter::exact('service_site_id'),
            AllowedFilter::scope('customer_name'),
            AllowedFilter::scope('service_site_name'),
        ]);
    }

    public static function relations(): array
    {
        return [
            'customer',
            'serviceSite',
            'visits',
            'visits.assignments',
            'visits.assignments.employee',
            'tasks',
            'tasks.completedBy',
            'materials',
            'findings',
            'findings.creator',
            'findings.visit',
            'serviceRequests',
            'plannedMaintenances',
        ];
    }
}
