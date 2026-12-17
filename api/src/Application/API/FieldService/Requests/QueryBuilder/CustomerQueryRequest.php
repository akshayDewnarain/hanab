<?php

namespace Application\API\FieldService\Requests\QueryBuilder;

use Application\API\Support\QueryBuilders\ApiQueryBuilder;
use Domain\FieldService\Helpers\CustomerHelper;
use Domain\FieldService\Models\Customer;
use Domain\Support\Http\Requests\QueryBuilders\BaseModelQueryRequest;
use Domain\Support\Http\Requests\QueryBuilders\BaseQueryBuilder;

class CustomerQueryRequest extends BaseModelQueryRequest
{
    public function queryBuilder(): BaseQueryBuilder
    {
        return $this->baseQueryBuilder(Customer::class)
            ->defaultSort('name')
            ->allowedFilters(CustomerHelper::filterable())
            ->allowedIncludes(CustomerHelper::relations())
            ->allowedSorts(CustomerHelper::sortable())
            ->search(CustomerHelper::searchable());
    }

    protected function queryClass(): mixed
    {
        return ApiQueryBuilder::class;
    }
}
