<?php

namespace Application\API\FieldService\Requests\QueryBuilder;

use Application\API\Support\QueryBuilders\ApiQueryBuilder;
use Domain\FieldService\Helpers\ServiceSiteHelper;
use Domain\FieldService\Models\ServiceSite;
use Domain\Support\Http\Requests\QueryBuilders\BaseModelQueryRequest;
use Domain\Support\Http\Requests\QueryBuilders\BaseQueryBuilder;

class ServiceSiteQueryRequest extends BaseModelQueryRequest
{
    public function queryBuilder(): BaseQueryBuilder
    {
        return $this->baseQueryBuilder(ServiceSite::class)
            ->with(['customer'])
            ->defaultSort('name')
            ->allowedFilters(ServiceSiteHelper::filterable())
            ->allowedIncludes(ServiceSiteHelper::relations())
            ->allowedSorts(ServiceSiteHelper::sortable())
            ->search(ServiceSiteHelper::searchable());
    }

    protected function queryClass(): mixed
    {
        return ApiQueryBuilder::class;
    }
}
