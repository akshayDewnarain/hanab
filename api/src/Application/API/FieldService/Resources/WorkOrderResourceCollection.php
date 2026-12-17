<?php

namespace Application\API\FieldService\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class WorkOrderResourceCollection extends ResourceCollection
{
    /** {@inheritdoc} */
    public $collects = WorkOrderResource::class;
}
