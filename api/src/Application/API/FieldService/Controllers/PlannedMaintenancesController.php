<?php

namespace Application\API\FieldService\Controllers;

use Application\API\FieldService\Requests\PlannedMaintenanceCalendarRequest;
use Application\API\FieldService\Requests\PlannedMaintenanceRequest;
use Application\API\FieldService\Requests\QueryBuilder\PlannedMaintenanceQueryRequest;
use Application\API\FieldService\Requests\WorkOrderRequest;
use Application\API\FieldService\Resources\PlannedMaintenanceResource;
use Application\API\FieldService\Resources\PlannedMaintenanceResourceCollection;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Actions\CreateAndLinkPlannedMaintenanceWorkOrderAction;
use Domain\FieldService\Actions\CreatePlannedMaintenanceAction;
use Domain\FieldService\Actions\DeletePlannedMaintenanceAction;
use Domain\FieldService\Actions\LinkPlannedMaintenanceWorkOrderAction;
use Domain\FieldService\Actions\UpdatePlannedMaintenanceAction;
use Domain\FieldService\DataTransferObjects\PlannedMaintenanceData;
use Domain\FieldService\DataTransferObjects\WorkOrderData;
use Domain\FieldService\Enums\WorkOrderSource;
use Domain\FieldService\Helpers\PlannedMaintenanceHelper;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Queries\PlannedMaintenanceCalendarQuery;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Http\Controllers\BaseAPICrudController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlannedMaintenancesController extends BaseAPICrudController
{
    public function index(PlannedMaintenanceQueryRequest $request): JsonResponse
    {
        WorkOrderGuard::permit(PermissionService::viewPermission(PlannedMaintenance::class));

        return $this->handleIndex($request);
    }

    public function calendar(PlannedMaintenanceCalendarRequest $request): JsonResponse
    {
        WorkOrderGuard::permit(PermissionService::viewPermission(PlannedMaintenance::class));
        WorkOrderGuard::permit(PermissionService::viewPermission(WorkOrder::class));

        return response()->json([
            'data' => app(PlannedMaintenanceCalendarQuery::class)->execute($request->validated()),
        ]);
    }

    public function store(PlannedMaintenanceRequest $request): JsonResponse
    {
        return $this->handleStore($request);
    }

    public function show(PlannedMaintenance $plannedMaintenance): JsonResponse
    {
        WorkOrderGuard::permit(PermissionService::viewPermission(PlannedMaintenance::class));

        return $this->handleShow($plannedMaintenance);
    }

    public function update(PlannedMaintenanceRequest $request, PlannedMaintenance $plannedMaintenance): JsonResponse
    {
        return $this->handleUpdate($request, $plannedMaintenance);
    }

    public function destroy(PlannedMaintenance $plannedMaintenance): JsonResponse
    {
        if ($plannedMaintenance->workOrders()->exists()) {
            throw ValidationException::withMessages([
                'planned_maintenance' => __('field_service.maintenance_delete'),
            ]);
        }

        return $this->handleDestroy($plannedMaintenance);
    }

    public function linkWorkOrder(Request $request, PlannedMaintenance $plannedMaintenance): JsonResponse
    {
        WorkOrderGuard::permit('link planned maintenance work orders');

        if ($request->filled('work_order_id') && ! $request->filled('title')) {
            $validated = $request->validate([
                'work_order_id' => ['required', 'integer', Rule::exists('work_orders', 'id')],
            ]);
            $workOrder = WorkOrder::query()->findOrFail($validated['work_order_id']);
            $plannedMaintenance = LinkPlannedMaintenanceWorkOrderAction::make()->execute($plannedMaintenance, $workOrder);
            $plannedMaintenance->load($this->relationsToAlwaysLoad());

            return $this->resource()::make($plannedMaintenance)->response();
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
        CreateAndLinkPlannedMaintenanceWorkOrderAction::make()->execute(
            $plannedMaintenance,
            WorkOrderData::from($validated),
        );
        $plannedMaintenance->load($this->relationsToAlwaysLoad());

        return $this->resource()::make($plannedMaintenance)->response();
    }

    protected function permissions(): array
    {
        return [
            'create' => PermissionService::createPermission(PlannedMaintenance::class),
            'update' => PermissionService::updatePermission(PlannedMaintenance::class),
            'delete' => PermissionService::deletePermission(PlannedMaintenance::class),
        ];
    }

    protected function relationsToAlwaysLoad(): array
    {
        return [
            'customer',
            'serviceSite',
            'workOrders',
        ];
    }

    protected function defaultIndexSort(): string
    {
        return 'planned_date';
    }

    protected function modelName(): string
    {
        return 'planned maintenances';
    }

    protected function routeModelParameter(): string
    {
        return 'plannedMaintenance';
    }

    protected function model(): mixed
    {
        return PlannedMaintenance::class;
    }

    protected function helper(): mixed
    {
        return PlannedMaintenanceHelper::class;
    }

    protected function dto(): mixed
    {
        return PlannedMaintenanceData::class;
    }

    protected function resource(): mixed
    {
        return PlannedMaintenanceResource::class;
    }

    protected function resourceCollection(): mixed
    {
        return PlannedMaintenanceResourceCollection::class;
    }

    protected function createActionClass(): string
    {
        return CreatePlannedMaintenanceAction::class;
    }

    protected function updateActionClass(): string
    {
        return UpdatePlannedMaintenanceAction::class;
    }

    protected function deleteActionClass(): string
    {
        return DeletePlannedMaintenanceAction::class;
    }
}
