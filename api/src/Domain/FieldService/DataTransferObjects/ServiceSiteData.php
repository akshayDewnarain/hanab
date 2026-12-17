<?php

namespace Domain\FieldService\DataTransferObjects;

use Domain\Support\DataTransferObjects\BaseData;

class ServiceSiteData extends BaseData
{
    public function __construct(
        public int $customer_id,
        public string $name,
        public string $street,
        public string $postal_code,
        public string $city,
        public string $country,
        public bool $is_active,
        public ?string $instructions = null,
    ) {}
}
