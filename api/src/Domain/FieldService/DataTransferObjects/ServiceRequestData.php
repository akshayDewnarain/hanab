<?php

namespace Domain\FieldService\DataTransferObjects;

use Domain\FieldService\Enums\ServiceRequestChannel;
use Domain\FieldService\Enums\ServiceRequestPreferredWindow;
use Domain\FieldService\Enums\ServiceRequestType;
use Domain\Support\DataTransferObjects\BaseData;

class ServiceRequestData extends BaseData
{
    public function __construct(
        public string $title,
        public string $description,
        public int $customer_id,
        public string $reporter_name,
        public ServiceRequestChannel $channel,
        public string $received_at,
        public ?int $service_site_id = null,
        public ?string $reporter_email = null,
        public ?string $reporter_phone = null,
        public ?string $internal_notes = null,
        public ?ServiceRequestType $request_type = null,
        public ?string $preferred_service_date = null,
        public ?ServiceRequestPreferredWindow $preferred_time_window = null,
    ) {}
}
