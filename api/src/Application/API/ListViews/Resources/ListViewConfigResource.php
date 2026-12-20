<?php

namespace Application\API\ListViews\Resources;

use BackedEnum;
use Domain\ListViews\Models\ListViewConfig;
use Domain\Support\Http\Resources\BaseResource;
use Illuminate\Http\Request;

/** @property-read ListViewConfig $resource */
class ListViewConfigResource extends BaseResource
{
    public function toArray(Request $request): array
    {
        return $this->withAttributes([
            'entity',
            'name',
            'description',
            'scope',
            'user_id',
            'configuration',
            'is_default',
            'created_by',
            'updated_by',
        ]);
    }

    protected function transformValue(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        return parent::transformValue($value);
    }
}
