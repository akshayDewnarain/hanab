<?php

namespace Application\API\FieldService\Requests\QueryBuilder;

use Application\API\Support\QueryBuilders\ApiQueryBuilder;
use Domain\FieldService\Helpers\ServiceRequestHelper;
use Domain\FieldService\Models\ServiceRequest;
use Domain\Support\Http\Requests\QueryBuilders\BaseModelQueryRequest;
use Domain\Support\Http\Requests\QueryBuilders\BaseQueryBuilder;

class ServiceRequestQueryRequest extends BaseModelQueryRequest
{
    public function queryBuilder(): BaseQueryBuilder
    {
        return $this->baseQueryBuilder(ServiceRequest::class)
            ->with(['customer', 'serviceSite'])
            ->defaultSort('-received_at')
            ->allowedFilters(ServiceRequestHelper::filterable())
            ->allowedIncludes(ServiceRequestHelper::relations())
            ->allowedSorts(ServiceRequestHelper::sortable())
            ->search(ServiceRequestHelper::searchable());
    }

    protected function queryClass(): mixed
    {
        return ApiQueryBuilder::class;
    }
}
