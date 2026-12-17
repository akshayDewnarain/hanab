<?php

namespace Domain\FieldService\Policies;

use Domain\FieldService\Models\Customer;
use Domain\Support\Policies\BasePolicy;

class CustomerPolicy extends BasePolicy
{
    protected function model(): string
    {
        return Customer::class;
    }
}
