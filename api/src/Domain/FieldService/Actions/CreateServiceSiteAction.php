<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\ServiceSiteData;
use Domain\FieldService\Models\ServiceSite;
use Domain\Support\Actions\BaseAction;

class CreateServiceSiteAction extends BaseAction
{
    public function execute(ServiceSiteData $data): ServiceSite
    {
        $model = new ServiceSite;
        $model->fill($data->getUpdateData($model));
        $model->save();

        return $model;
    }
}
