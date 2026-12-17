<?php

namespace Application\API\FieldService\Resources;

use Domain\FieldService\Models\Customer;
use Domain\Support\Http\Resources\BaseResource;
use Illuminate\Http\Request;

/** @property-read Customer $resource */
class CustomerResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return $this->withAttributes([
            'name',
            'reference',
            'email',
            'phone',
            'is_active',
        ]);
    }
}
