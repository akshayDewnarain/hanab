<?php

namespace Domain\FieldService\DataTransferObjects;

use Domain\Support\DataTransferObjects\BaseData;

class WorkOrderFindingData extends BaseData
{
    public function __construct(
        public string $title,
        public ?string $description = null,
        public ?int $service_visit_id = null,
    ) {}
}
