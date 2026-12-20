<?php

namespace Application\API\FieldService\Controllers;

use Domain\FieldService\Queries\FieldServiceDashboardQuery;
use Domain\FieldService\Support\WorkOrderGuard;
use Illuminate\Http\JsonResponse;

class FieldServiceDashboardController
{
    public function show(): JsonResponse
    {
        $user = WorkOrderGuard::permit('view work_orders');

        return response()->json([
            'data' => app(FieldServiceDashboardQuery::class)->execute($user),
        ]);
    }
}
