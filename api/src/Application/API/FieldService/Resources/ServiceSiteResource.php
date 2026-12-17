<?php

namespace Application\API\FieldService\Resources;

use Domain\FieldService\Models\ServiceSite;
use Domain\Support\Http\Resources\BaseResource;
use Illuminate\Http\Request;

/** @property-read ServiceSite $resource */
class ServiceSiteResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return $this->withAttributes([
            'customer_id',
            'name',
            'street',
            'postal_code',
            'city',
            'country',
            'instructions',
            'is_active',
        ], [
            'customer' => $this->resource->relationLoaded('customer') && $this->resource->customer
                ? [
                    'id' => $this->resource->customer->id,
                    'name' => $this->resource->customer->name,
                ]
                : null,
        ]);
    }
}
