<?php

namespace Domain\FieldService\QueryBuilders;

use Domain\FieldService\Helpers\ServiceSiteHelper;
use Domain\Support\QueryBuilders\BaseBuilder;

class ServiceSiteQueryBuilder extends BaseBuilder
{
    public function helper(): string
    {
        return ServiceSiteHelper::class;
    }
}
