<?php

namespace Application\API\ListViews\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class ListViewConfigResourceCollection extends ResourceCollection
{
    public $collects = ListViewConfigResource::class;
}
