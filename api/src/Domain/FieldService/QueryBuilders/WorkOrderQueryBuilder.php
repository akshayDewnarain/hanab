<?php

namespace Domain\FieldService\QueryBuilders;

use Domain\FieldService\Helpers\WorkOrderHelper;
use Domain\Support\QueryBuilders\BaseBuilder;

class WorkOrderQueryBuilder extends BaseBuilder
{
    public function helper(): string
    {
        return WorkOrderHelper::class;
    }
}
