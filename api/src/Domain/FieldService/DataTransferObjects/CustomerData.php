<?php

namespace Domain\FieldService\DataTransferObjects;

use Domain\Support\DataTransferObjects\BaseData;

class CustomerData extends BaseData
{
    public function __construct(
        public string $name,
        public bool $is_active,
        public ?string $reference = null,
        public ?string $email = null,
        public ?string $phone = null,
    ) {}
}
