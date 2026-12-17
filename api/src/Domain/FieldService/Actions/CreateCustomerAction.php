<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\CustomerData;
use Domain\FieldService\Models\Customer;
use Domain\Support\Actions\BaseAction;

class CreateCustomerAction extends BaseAction
{
    public function execute(CustomerData $data): Customer
    {
        $model = new Customer;
        $model->fill($data->getUpdateData($model));
        $model->save();

        return $model;
    }
}
