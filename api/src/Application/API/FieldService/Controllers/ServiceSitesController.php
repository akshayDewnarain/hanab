<?php

namespace Application\API\FieldService\Controllers;

use Application\API\FieldService\Requests\QueryBuilder\ServiceSiteQueryRequest;
use Application\API\FieldService\Requests\ServiceSiteRequest;
use Application\API\FieldService\Resources\ServiceSiteResource;
use Application\API\FieldService\Resources\ServiceSiteResourceCollection;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Actions\CreateServiceSiteAction;
use Domain\FieldService\Actions\DeleteServiceSiteAction;
use Domain\FieldService\Actions\UpdateServiceSiteAction;
use Domain\FieldService\DataTransferObjects\ServiceSiteData;
use Domain\FieldService\Helpers\ServiceSiteHelper;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Support\WorkOrderGuard;
use Domain\Support\Http\Controllers\BaseAPICrudController;
use Illuminate\Http\JsonResponse;

class ServiceSitesController extends BaseAPICrudController
{
    public function index(ServiceSiteQueryRequest $request): JsonResponse
    {
        abort_unless(WorkOrderGuard::canReadCustomers(WorkOrderGuard::user()), 403);

        return $this->handleIndex($request);
    }

    public function store(ServiceSiteRequest $request): JsonResponse
    {
        return $this->handleStore($request);
    }

    public function show(ServiceSite $serviceSite): JsonResponse
    {
        abort_unless(WorkOrderGuard::canReadCustomers(WorkOrderGuard::user()), 403);

        return $this->handleShow($serviceSite);
    }

    public function update(ServiceSiteRequest $request, ServiceSite $serviceSite): JsonResponse
    {
        return $this->handleUpdate($request, $serviceSite);
    }

    public function destroy(ServiceSite $serviceSite): JsonResponse
    {
        if ($serviceSite->workOrders()->exists() || $serviceSite->serviceRequests()->exists() || $serviceSite->plannedMaintenances()->exists()) {
            abort(409, __('field_service.site_in_use'));
        }

        return $this->handleDestroy($serviceSite);
    }

    protected function permissions(): array
    {
        return [
            'create' => PermissionService::createPermission(ServiceSite::class),
            'update' => PermissionService::updatePermission(ServiceSite::class),
            'delete' => PermissionService::deletePermission(ServiceSite::class),
        ];
    }

    protected function relationsToAlwaysLoad(): array
    {
        return ['customer'];
    }

    protected function modelName(): string
    {
        return 'service sites';
    }

    protected function routeModelParameter(): string
    {
        return 'service_site';
    }

    protected function model(): mixed
    {
        return ServiceSite::class;
    }

    protected function helper(): mixed
    {
        return ServiceSiteHelper::class;
    }

    protected function dto(): mixed
    {
        return ServiceSiteData::class;
    }

    protected function resource(): mixed
    {
        return ServiceSiteResource::class;
    }

    protected function resourceCollection(): mixed
    {
        return ServiceSiteResourceCollection::class;
    }

    protected function createActionClass(): string
    {
        return CreateServiceSiteAction::class;
    }

    protected function updateActionClass(): string
    {
        return UpdateServiceSiteAction::class;
    }

    protected function deleteActionClass(): string
    {
        return DeleteServiceSiteAction::class;
    }
}
