<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Models\ServiceSite;
use Domain\Support\Actions\BaseAction;
use Illuminate\Database\QueryException;

class DeleteServiceSiteAction extends BaseAction
{
    public function execute(ServiceSite $model): bool
    {
        try {
            return (bool) $model->delete();
        } catch (QueryException) {
            abort(409, __('field_service.site_in_use'));
        }
    }
}
