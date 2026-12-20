<?php

namespace Domain\FieldService\Policies;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\ServiceRequest;
use Domain\Support\Policies\BasePolicy;

class ServiceRequestPolicy extends BasePolicy
{
    protected function model(): string
    {
        return ServiceRequest::class;
    }

    public function resolve(User $auth, ServiceRequest $serviceRequest): bool
    {
        return $auth->can('resolve service requests');
    }

    public function link(User $auth, ServiceRequest $serviceRequest): bool
    {
        return $auth->can('link service request work orders');
    }
}
