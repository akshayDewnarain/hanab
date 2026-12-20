<?php

namespace Application\API\FieldService\Requests\QueryBuilder;

use Application\API\Support\QueryBuilders\ApiQueryBuilder;
use Domain\FieldService\Helpers\PlannedMaintenanceHelper;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\Support\Http\Requests\QueryBuilders\BaseModelQueryRequest;
use Domain\Support\Http\Requests\QueryBuilders\BaseQueryBuilder;

class PlannedMaintenanceQueryRequest extends BaseModelQueryRequest
{
    public function queryBuilder(): BaseQueryBuilder
    {
        return $this->baseQueryBuilder(PlannedMaintenance::class)
            ->with(['customer', 'serviceSite', 'workOrders'])
            ->defaultSort('planned_date')
            ->allowedFilters(PlannedMaintenanceHelper::filterable())
            ->allowedIncludes(PlannedMaintenanceHelper::relations())
            ->allowedSorts(PlannedMaintenanceHelper::sortable())
            ->search(PlannedMaintenanceHelper::searchable());
    }

    protected function queryClass(): mixed
    {
        return ApiQueryBuilder::class;
    }
}
