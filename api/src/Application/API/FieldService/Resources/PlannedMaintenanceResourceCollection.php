<?php

namespace Application\API\FieldService\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class PlannedMaintenanceResourceCollection extends ResourceCollection
{
    /** {@inheritdoc} */
    public $collects = PlannedMaintenanceResource::class;
}
