<?php

namespace Application\API\FieldService\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class ServiceRequestResourceCollection extends ResourceCollection
{
    /** {@inheritdoc} */
    public $collects = ServiceRequestResource::class;
}
