<?php

namespace Domain\FieldService\Helpers;

use Domain\Support\Helpers\BaseHelper;
use Spatie\QueryBuilder\AllowedFilter;

class CustomerHelper extends BaseHelper
{
    public static function searchable(): array
    {
        return ['name', 'reference', 'email', 'phone'];
    }

    public static function sortable(): array
    {
        return array_merge(parent::sortable(), ['name', 'reference', 'is_active']);
    }

    public static function filterable(): array
    {
        return array_merge(parent::filterable(), [
            AllowedFilter::partial('name'),
            AllowedFilter::exact('is_active'),
            AllowedFilter::exact('reference'),
        ]);
    }

    public static function relations(): array
    {
        return ['serviceSites'];
    }
}
