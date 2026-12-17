<?php

namespace Domain\FieldService\QueryBuilders;

use Domain\FieldService\Helpers\CustomerHelper;
use Domain\Support\QueryBuilders\BaseBuilder;

class CustomerQueryBuilder extends BaseBuilder
{
    public function helper(): string
    {
        return CustomerHelper::class;
    }
}
