<?php

namespace Domain\FieldService\DataTransferObjects;

use Domain\Support\DataTransferObjects\BaseData;

class PlannedMaintenanceData extends BaseData
{
    public function __construct(
        public string $title,
        public int $customer_id,
        public int $service_site_id,
        public string $planned_date,
        public ?string $description = null,
        public ?string $notes = null,
    ) {}
}
