<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\DataTransferObjects\CustomerData;
use Domain\FieldService\Models\Customer;
use Domain\Support\Actions\BaseAction;

class UpdateCustomerAction extends BaseAction
{
    public function execute(Customer $model, CustomerData $data): Customer
    {
        $model->update($data->getUpdateData($model));

        return $model;
    }
}
