<?php

namespace Application\API\FieldService\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class ServiceSiteResourceCollection extends ResourceCollection
{
    /** {@inheritdoc} */
    public $collects = ServiceSiteResource::class;
}
