<?php

namespace Domain\FieldService\DataTransferObjects;

use Domain\FieldService\Enums\WorkOrderPriority;
use Domain\FieldService\Enums\WorkOrderSource;
use Domain\FieldService\Enums\WorkOrderType;
use Domain\Support\DataTransferObjects\BaseData;

class WorkOrderData extends BaseData
{
    public function __construct(
        public string $title,
        public int $customer_id,
        public int $service_site_id,
        public WorkOrderType $type,
        public WorkOrderPriority $priority,
        public WorkOrderSource $source,
        public ?string $description = null,
        public ?string $contact_name = null,
        public ?string $contact_email = null,
        public ?string $contact_phone = null,
        public ?string $customer_reference = null,
        public ?string $requested_date = null,
        public ?string $due_date = null,
    ) {}
}
