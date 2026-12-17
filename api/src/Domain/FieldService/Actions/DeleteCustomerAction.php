<?php

namespace Domain\FieldService\Actions;

use Domain\FieldService\Models\Customer;
use Domain\Support\Actions\BaseAction;
use Illuminate\Database\QueryException;

class DeleteCustomerAction extends BaseAction
{
    public function execute(Customer $model): bool
    {
        try {
            return (bool) $model->delete();
        } catch (QueryException) {
            abort(409, __('field_service.customer_in_use'));
        }
    }
}
