<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\ServiceSiteData;
use Domain\FieldService\Models\ServiceSite;
use Domain\Support\Actions\BaseAction;

class UpdateServiceSiteAction extends BaseAction
{
    public function execute(ServiceSite $model, ServiceSiteData $data): ServiceSite
    {
        $model->update($data->getUpdateData($model));

        return $model;
    }
}
