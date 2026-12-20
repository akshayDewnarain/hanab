<?php

namespace Application\API\FieldService\Controllers;

use Application\API\FieldService\Requests\CustomerRequest;
use Application\API\FieldService\Requests\QueryBuilder\CustomerQueryRequest;
use Application\API\FieldService\Resources\CustomerResource;
use Application\API\FieldService\Resources\CustomerResourceCollection;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Actions\CreateCustomerAction;
use Domain\FieldService\Actions\DeleteCustomerAction;
use Domain\FieldService\Actions\UpdateCustomerAction;
use Domain\FieldService\DataTransferObjects\CustomerData;
use Domain\FieldService\Helpers\CustomerHelper;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Http\Controllers\BaseAPICrudController;
use Illuminate\Http\JsonResponse;

class CustomersController extends BaseAPICrudController
{
    public function index(CustomerQueryRequest $request): JsonResponse
    {
        abort_unless(WorkOrderGuard::canReadCustomers(WorkOrderGuard::user()), 403);

        return $this->handleIndex($request);
    }

    public function store(CustomerRequest $request): JsonResponse
    {
        return $this->handleStore($request);
    }

    public function show(Customer $customer): JsonResponse
    {
        abort_unless(WorkOrderGuard::canReadCustomers(WorkOrderGuard::user()), 403);

        return $this->handleShow($customer);
    }

    public function update(CustomerRequest $request, Customer $customer): JsonResponse
    {
        return $this->handleUpdate($request, $customer);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        if ($customer->serviceSites()->exists() || $customer->workOrders()->exists() || $customer->serviceRequests()->exists() || $customer->plannedMaintenances()->exists()) {
            abort(409, __('field_service.customer_in_use'));
        }

        return $this->handleDestroy($customer);
    }

    protected function permissions(): array
    {
        return [
            'create' => PermissionService::createPermission(Customer::class),
            'update' => PermissionService::updatePermission(Customer::class),
            'delete' => PermissionService::deletePermission(Customer::class),
        ];
    }

    protected function modelName(): string
    {
        return 'customers';
    }

    protected function routeModelParameter(): string
    {
        return 'customer';
    }

    protected function model(): mixed
    {
        return Customer::class;
    }

    protected function helper(): mixed
    {
        return CustomerHelper::class;
    }

    protected function dto(): mixed
    {
        return CustomerData::class;
    }

    protected function resource(): mixed
    {
        return CustomerResource::class;
    }

    protected function resourceCollection(): mixed
    {
        return CustomerResourceCollection::class;
    }

    protected function createActionClass(): string
    {
        return CreateCustomerAction::class;
    }

    protected function updateActionClass(): string
    {
        return UpdateCustomerAction::class;
    }

    protected function deleteActionClass(): string
    {
        return DeleteCustomerAction::class;
    }
}
