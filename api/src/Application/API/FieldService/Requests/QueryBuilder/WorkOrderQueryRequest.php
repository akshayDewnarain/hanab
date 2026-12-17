<?php

namespace Application\API\FieldService\Requests\QueryBuilder;

use Application\API\Support\QueryBuilders\ApiQueryBuilder;
use Domain\FieldService\Helpers\WorkOrderHelper;
use Domain\FieldService\Models\WorkOrder;
use Domain\Support\Http\Requests\QueryBuilders\BaseModelQueryRequest;
use Domain\Support\Http\Requests\QueryBuilders\BaseQueryBuilder;

class WorkOrderQueryRequest extends BaseModelQueryRequest
{
    public function queryBuilder(): BaseQueryBuilder
    {
        return $this->baseQueryBuilder(WorkOrder::class)
            ->with(['customer', 'serviceSite', 'visits.assignments.employee'])
            ->defaultSort('-updated_at')
            ->allowedFilters(WorkOrderHelper::filterable())
            ->allowedIncludes(WorkOrderHelper::relations())
            ->allowedSorts(WorkOrderHelper::sortable())
            ->search(WorkOrderHelper::searchable());
    }

    protected function queryClass(): mixed
    {
        return ApiQueryBuilder::class;
    }
}
