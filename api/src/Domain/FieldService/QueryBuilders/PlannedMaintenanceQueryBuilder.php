<?php

namespace Domain\FieldService\QueryBuilders;

use Domain\FieldService\Helpers\PlannedMaintenanceHelper;
use Domain\Support\QueryBuilders\BaseBuilder;

class PlannedMaintenanceQueryBuilder extends BaseBuilder
{
    public function helper(): string
    {
        return PlannedMaintenanceHelper::class;
    }

    public function plannedDateBetween(mixed $begin = null, mixed $end = null): static
    {
        if (is_array($begin)) {
            $end = $begin[1] ?? null;
            $begin = $begin[0] ?? null;
        }

        $begin = is_string($begin) && $begin !== '' ? substr($begin, 0, 10) : null;
        $end = is_string($end) && $end !== '' ? substr($end, 0, 10) : null;

        if ($begin && $end) {
            return $this->whereBetween('planned_date', [$begin, $end]);
        }

        if ($begin) {
            return $this->whereDate('planned_date', '>=', $begin);
        }

        if ($end) {
            return $this->whereDate('planned_date', '<=', $end);
        }

        return $this;
    }
}
