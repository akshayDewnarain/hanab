<?php

namespace Domain\FieldService\Policies;

use Domain\FieldService\Models\ServiceSite;
use Domain\Support\Policies\BasePolicy;

class ServiceSitePolicy extends BasePolicy
{
    protected function model(): string
    {
        return ServiceSite::class;
    }
}
