<?php

namespace Domain\FieldService\QueryBuilders;

use Domain\FieldService\Helpers\ServiceRequestHelper;
use Domain\Support\QueryBuilders\BaseBuilder;

class ServiceRequestQueryBuilder extends BaseBuilder
{
    public function helper(): string
    {
        return ServiceRequestHelper::class;
    }
}
