<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Models\ServiceRequest;
use Domain\Support\Actions\BaseAction;

class DeleteServiceRequestAction extends BaseAction
{
    public function execute(ServiceRequest $model): bool
    {
        return (bool) $model->delete();
    }
}
