<?php

namespace Application\API\FieldService\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class CustomerResourceCollection extends ResourceCollection
{
    /** {@inheritdoc} */
    public $collects = CustomerResource::class;
}
