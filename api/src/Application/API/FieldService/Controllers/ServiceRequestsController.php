<?php

namespace Application\API\FieldService\Controllers;

use Application\API\FieldService\Requests\QueryBuilder\ServiceRequestQueryRequest;
use Application\API\FieldService\Requests\ServiceRequestRequest;
use Application\API\FieldService\Requests\WorkOrderRequest;
use Application\API\FieldService\Resources\ServiceRequestResource;
use Application\API\FieldService\Resources\ServiceRequestResourceCollection;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Actions\CreateAndLinkServiceRequestWorkOrderAction;
use Domain\FieldService\Actions\CreateServiceRequestAction;
use Domain\FieldService\Actions\DeleteServiceRequestAction;
use Domain\FieldService\Actions\LinkServiceRequestWorkOrderAction;
use Domain\FieldService\Actions\PublishServiceRequestCustomerUpdateAction;
use Domain\FieldService\Actions\TransitionServiceRequestAction;
use Domain\FieldService\Actions\UpdateServiceRequestAction;
use Domain\FieldService\DataTransferObjects\ServiceRequestData;
use Domain\FieldService\DataTransferObjects\WorkOrderData;
use Domain\FieldService\Enums\ServiceRequestStatus;
use Domain\FieldService\Enums\WorkOrderSource;
use Domain\FieldService\Helpers\ServiceRequestHelper;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\ServiceRequestActivity;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Http\Controllers\BaseAPICrudController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceRequestsController extends BaseAPICrudController
{
    public function index(ServiceRequestQueryRequest $request): JsonResponse
    {
        WorkOrderGuard::permit(PermissionService::viewPermission(ServiceRequest::class));

        return $this->handleIndex($request);
    }

    public function store(ServiceRequestRequest $request): JsonResponse
    {
        return $this->handleStore($request);
    }

    public function show(ServiceRequest $serviceRequest): JsonResponse
    {
        WorkOrderGuard::permit(PermissionService::viewPermission(ServiceRequest::class));

        return $this->handleShow($serviceRequest);
    }

    public function update(ServiceRequestRequest $request, ServiceRequest $serviceRequest): JsonResponse
    {
        return $this->handleUpdate($request, $serviceRequest);
    }

    public function destroy(ServiceRequest $serviceRequest): JsonResponse
    {
        if ($serviceRequest->status !== ServiceRequestStatus::New || $serviceRequest->workOrders()->exists()) {
            throw ValidationException::withMessages([
                'service_request' => __('field_service.request_delete'),
            ]);
        }

        return $this->handleDestroy($serviceRequest);
    }

    public function status(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $requested = ServiceRequestStatus::tryFrom((string) $request->input('status'));
        $permission = $requested === ServiceRequestStatus::Handled
            ? 'resolve service requests'
            : PermissionService::updatePermission(ServiceRequest::class);
        WorkOrderGuard::permit($permission);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ServiceRequestStatus::class)],
            'resolution' => ['nullable', 'string', 'max:5000'],
        ]);
        $status = ServiceRequestStatus::from($validated['status']);

        if ($status === ServiceRequestStatus::Handled && trim((string) ($validated['resolution'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'resolution' => __('field_service.request_resolution'),
            ]);
        }

        $serviceRequest = TransitionServiceRequestAction::make()->execute(
            $serviceRequest,
            $status,
            $validated['resolution'] ?? null,
        );
        $serviceRequest->load($this->relationsToAlwaysLoad());

        return $this->resource()::make($serviceRequest)->response();
    }

    public function linkWorkOrder(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        WorkOrderGuard::permit('link service request work orders');

        if ($request->filled('work_order_id') && ! $request->filled('title')) {
            $validated = $request->validate([
                'work_order_id' => ['required', 'integer', Rule::exists('work_orders', 'id')],
            ]);
            $workOrder = WorkOrder::query()->findOrFail($validated['work_order_id']);
            $serviceRequest = LinkServiceRequestWorkOrderAction::make()->execute($serviceRequest, $workOrder);
            $serviceRequest->load($this->relationsToAlwaysLoad());

            return $this->resource()::make($serviceRequest)->response();
        }

        WorkOrderGuard::permit(PermissionService::createPermission(WorkOrder::class));

        $request->merge([
            'source' => $request->input('source', WorkOrderSource::Internal->value),
            'description' => $request->filled('description') ? $request->input('description') : null,
            'contact_name' => $request->filled('contact_name') ? $request->input('contact_name') : null,
            'contact_email' => $request->filled('contact_email') ? $request->input('contact_email') : null,
            'contact_phone' => $request->filled('contact_phone') ? $request->input('contact_phone') : null,
            'customer_reference' => $request->filled('customer_reference') ? $request->input('customer_reference') : null,
            'requested_date' => $request->filled('requested_date') ? $request->input('requested_date') : null,
            'due_date' => $request->filled('due_date') ? $request->input('due_date') : null,
        ]);

        $workOrderRequest = WorkOrderRequest::createFrom($request);
        $validated = $request->validate($workOrderRequest->rules(), $workOrderRequest->messages());
        CreateAndLinkServiceRequestWorkOrderAction::make()->execute(
            $serviceRequest,
            WorkOrderData::from($validated),
        );
        $serviceRequest->load($this->relationsToAlwaysLoad());

        return $this->resource()::make($serviceRequest)->response();
    }

    public function activity(ServiceRequest $serviceRequest): JsonResponse
    {
        WorkOrderGuard::permit(PermissionService::viewPermission(ServiceRequest::class));

        return response()->json(['data' => ServiceRequestActivity::timeline($serviceRequest)]);
    }

    public function publishCustomerUpdate(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        $user = WorkOrderGuard::permit('publish service request updates');
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);
        $message = trim($validated['message']);
        if ($message === '') {
            throw ValidationException::withMessages([
                'message' => __('field_service.customer_update_required'),
            ]);
        }

        PublishServiceRequestCustomerUpdateAction::make()->execute($serviceRequest, $user, $message);
        $serviceRequest->load($this->relationsToAlwaysLoad());

        return $this->resource()::make($serviceRequest)->response();
    }

    protected function permissions(): array
    {
        return [
            'create' => PermissionService::createPermission(ServiceRequest::class),
            'update' => PermissionService::updatePermission(ServiceRequest::class),
            'delete' => PermissionService::deletePermission(ServiceRequest::class),
        ];
    }

    protected function relationsToAlwaysLoad(): array
    {
        return [
            'customer',
            'serviceSite',
            'workOrders',
            'customerUpdates.author',
        ];
    }

    protected function defaultIndexSort(): string
    {
        return '-received_at';
    }

    protected function modelName(): string
    {
        return 'service requests';
    }

    protected function routeModelParameter(): string
    {
        return 'serviceRequest';
    }

    protected function model(): mixed
    {
        return ServiceRequest::class;
    }

    protected function helper(): mixed
    {
        return ServiceRequestHelper::class;
    }

    protected function dto(): mixed
    {
        return ServiceRequestData::class;
    }

    protected function resource(): mixed
    {
        return ServiceRequestResource::class;
    }

    protected function resourceCollection(): mixed
    {
        return ServiceRequestResourceCollection::class;
    }

    protected function createActionClass(): string
    {
        return CreateServiceRequestAction::class;
    }

    protected function updateActionClass(): string
    {
        return UpdateServiceRequestAction::class;
    }

    protected function deleteActionClass(): string
    {
        return DeleteServiceRequestAction::class;
    }
}
