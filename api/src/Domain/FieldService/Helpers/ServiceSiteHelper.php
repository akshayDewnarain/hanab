<?php

namespace Domain\FieldService\Helpers;

use Domain\Support\Helpers\BaseHelper;
use Spatie\QueryBuilder\AllowedFilter;

class ServiceSiteHelper extends BaseHelper
{
    public static function searchable(): array
    {
        return [
            'name',
            'street',
            'postal_code',
            'city',
            'customer' => ['name'],
        ];
    }

    public static function sortable(): array
    {
        return array_merge(parent::sortable(), ['name', 'city', 'is_active']);
    }

    public static function filterable(): array
    {
        return array_merge(parent::filterable(), [
            AllowedFilter::partial('name'),
            AllowedFilter::exact('city'),
            AllowedFilter::exact('customer_id'),
            AllowedFilter::exact('is_active'),
        ]);
    }

    public static function relations(): array
    {
        return ['customer'];
    }
}
