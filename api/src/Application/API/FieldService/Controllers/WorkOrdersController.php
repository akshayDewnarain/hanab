<?php

namespace Application\API\FieldService\Controllers;

use Application\API\FieldService\Requests\QueryBuilder\WorkOrderQueryRequest;
use Application\API\FieldService\Requests\WorkOrderRequest;
use Application\API\FieldService\Resources\WorkOrderResource;
use Application\API\FieldService\Resources\WorkOrderResourceCollection;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Actions\CreateWorkOrderAction;
use Domain\FieldService\Actions\DeleteWorkOrderAction;
use Domain\FieldService\Actions\TransitionWorkOrderAction;
use Domain\FieldService\Actions\UpdateWorkOrderAction;
use Domain\FieldService\DataTransferObjects\WorkOrderData;
use Domain\FieldService\Enums\WorkOrderStatus;
use Domain\FieldService\Helpers\WorkOrderHelper;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Http\Controllers\BaseAPICrudController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkOrdersController extends BaseAPICrudController
{
    public function index(WorkOrderQueryRequest $request): JsonResponse
    {
        WorkOrderGuard::permit(PermissionService::viewPermission(WorkOrder::class));

        return $this->handleIndex($request);
    }

    public function store(WorkOrderRequest $request): JsonResponse
    {
        return $this->handleStore($request);
    }

    public function show(WorkOrder $workOrder): JsonResponse
    {
        WorkOrderGuard::permit(PermissionService::viewPermission(WorkOrder::class));

        return $this->handleShow($workOrder);
    }

    public function update(WorkOrderRequest $request, WorkOrder $workOrder): JsonResponse
    {
        WorkOrderGuard::open($workOrder);

        return $this->handleUpdate($request, $workOrder);
    }

    public function destroy(WorkOrder $workOrder): JsonResponse
    {
        if ($workOrder->status !== WorkOrderStatus::Draft) {
            throw ValidationException::withMessages([
                'work_order' => __('field_service.draft_only'),
            ]);
        }

        return $this->handleDestroy($workOrder);
    }

    public function status(Request $request, WorkOrder $workOrder): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(WorkOrderStatus::class)],
            'resolution' => ['nullable', 'string', 'max:5000'],
        ]);
        $status = WorkOrderStatus::from($validated['status']);
        $permission = match ($status) {
            WorkOrderStatus::Completed => 'complete work orders',
            WorkOrderStatus::Cancelled => 'cancel work orders',
            default => PermissionService::updatePermission(WorkOrder::class),
        };
        WorkOrderGuard::permit($permission);

        if ($status === WorkOrderStatus::Completed && trim((string) ($validated['resolution'] ?? '')) === '') {
            $request->validate(
                ['resolution' => ['required', 'string', 'max:5000']],
                ['resolution.required' => __('field_service.resolution_required')],
            );
        }

        $workOrder = TransitionWorkOrderAction::make()->execute(
            $workOrder,
            $status,
            $validated['resolution'] ?? null,
        );
        $workOrder->load($this->relationsToAlwaysLoad());

        return $this->resource()::make($workOrder)->response();
    }

    protected function permissions(): array
    {
        return [
            'create' => PermissionService::createPermission(WorkOrder::class),
            'update' => PermissionService::updatePermission(WorkOrder::class),
            'delete' => PermissionService::deletePermission(WorkOrder::class),
        ];
    }

    protected function relationsToAlwaysLoad(): array
    {
        return [
            'customer',
            'serviceSite',
            'visits.assignments.employee',
            'tasks.completedBy',
            'materials',
            'findings.creator',
            'findings.visit',
            'serviceRequests',
            'plannedMaintenances',
        ];
    }

    protected function defaultIndexSort(): string
    {
        return '-updated_at';
    }

    protected function modelName(): string
    {
        return 'work orders';
    }

    protected function routeModelParameter(): string
    {
        return 'work_order';
    }

    protected function model(): mixed
    {
        return WorkOrder::class;
    }

    protected function helper(): mixed
    {
        return WorkOrderHelper::class;
    }

    protected function dto(): mixed
    {
        return WorkOrderData::class;
    }

    protected function resource(): mixed
    {
        return WorkOrderResource::class;
    }

    protected function resourceCollection(): mixed
    {
        return WorkOrderResourceCollection::class;
    }

    protected function createActionClass(): string
    {
        return CreateWorkOrderAction::class;
    }

    protected function updateActionClass(): string
    {
        return UpdateWorkOrderAction::class;
    }

    protected function deleteActionClass(): string
    {
        return DeleteWorkOrderAction::class;
    }
}
