<?php

namespace Application\API\ListViews\Controllers;

use Application\API\ListViews\Requests\DuplicateListViewConfigRequest;
use Application\API\ListViews\Requests\IndexListViewConfigRequest;
use Application\API\ListViews\Requests\StoreListViewConfigRequest;
use Application\API\ListViews\Requests\UpdateListViewConfigRequest;
use Application\API\ListViews\Resources\ListViewConfigResource;
use Application\API\ListViews\Resources\ListViewConfigResourceCollection;
use Domain\Auth\Models\User;
use Domain\ListViews\Actions\SetDefaultListViewConfigAction;
use Domain\ListViews\Enums\ListViewConfigScope;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Models\ListViewSetting;
use Domain\ListViews\Support\ListViewEntityCatalog;
use Domain\Support\Helpers\ApiResponse;
use Domain\Support\Http\Controllers\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListViewConfigController extends BaseController
{
    public function index(IndexListViewConfigRequest $request): JsonResponse
    {
        $user = $this->user($request);
        $query = ListViewConfig::query()->accessibleBy($user);

        if ($request->filled('entity')) {
            $query->forEntity((string) $request->validated('entity'));
        }

        if ($request->validated('scope') === 'global') {
            $query->global();
        }

        $configs = $query
            ->orderBy('entity')
            ->orderBy('scope')
            ->orderBy('name')
            ->get();

        return ListViewConfigResourceCollection::make($configs)->response();
    }

    public function store(StoreListViewConfigRequest $request): JsonResponse
    {
        $user = $this->user($request);
        $scope = ListViewConfigScope::from((string) $request->validated('scope'));
        $this->assertPersonalLimit($user, (string) $request->validated('entity'), $scope);

        $config = new ListViewConfig;
        $config->fill([
            'entity' => $request->validated('entity'),
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'configuration' => $request->configuration(),
        ]);
        $config->scope = $scope;
        $config->user_id = $scope === ListViewConfigScope::Personal ? $user->id : null;
        $config->is_default = false;
        $config->created_by = $user->id;
        $config->updated_by = $user->id;
        $config->save();

        if ($scope === ListViewConfigScope::Global && $request->boolean('is_default')) {
            $this->authorize('setDefault', $config);
            $config = SetDefaultListViewConfigAction::make()->execute($config);
        }

        return ListViewConfigResource::make($config)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $listViewConfig): JsonResponse
    {
        $config = $this->accessibleConfig($request, $listViewConfig);
        $this->authorize('view', $config);

        return ListViewConfigResource::make($config)->response();
    }

    public function update(UpdateListViewConfigRequest $request, int $listViewConfig): JsonResponse
    {
        $user = $this->user($request);
        $config = $this->accessibleConfig($request, $listViewConfig);
        $this->authorize('update', $config);

        $payload = $request->safe()->only(['name', 'description']);
        $configuration = $request->configuration();
        if ($configuration !== null) {
            $payload['configuration'] = $configuration;
        }

        $config->fill($payload);
        $config->updated_by = $user->id;
        $config->save();

        return ListViewConfigResource::make($config->refresh())->response();
    }

    public function destroy(Request $request, int $listViewConfig): JsonResponse
    {
        $config = $this->accessibleConfig($request, $listViewConfig);
        $this->authorize('delete', $config);
        $config->delete();

        return ApiResponse::deleted('List view configuration deleted.');
    }

    public function duplicate(DuplicateListViewConfigRequest $request, int $listViewConfig): JsonResponse
    {
        $user = $this->user($request);
        $source = $this->accessibleConfig($request, $listViewConfig);
        $this->authorize('duplicate', $source);

        $scope = ListViewConfigScope::from((string) $request->validated('scope', ListViewConfigScope::Personal->value));
        $this->assertPersonalLimit($user, $source->entity, $scope);

        $copy = new ListViewConfig;
        $copy->fill([
            'entity' => $source->entity,
            'name' => $request->validated('name') ?? $source->name,
            'description' => $request->exists('description') ? $request->validated('description') : $source->description,
            'configuration' => $source->configuration,
        ]);
        $copy->scope = $scope;
        $copy->user_id = $scope === ListViewConfigScope::Personal ? $user->id : null;
        $copy->is_default = false;
        $copy->created_by = $user->id;
        $copy->updated_by = $user->id;
        $copy->save();

        return ListViewConfigResource::make($copy)
            ->response()
            ->setStatusCode(201);
    }

    public function setDefault(Request $request, int $listViewConfig): JsonResponse
    {
        $user = $this->user($request);
        $config = $this->accessibleConfig($request, $listViewConfig);
        $this->authorize('setDefault', $config);

        $config->updated_by = $user->id;
        if ($request->exists('is_default') && ! $request->boolean('is_default')) {
            $config->is_default = false;
            $config->default_for_entity = null;
            $config->save();

            return ListViewConfigResource::make($config->refresh())->response();
        }

        $config = SetDefaultListViewConfigAction::make()->execute($config);

        return ListViewConfigResource::make($config)->response();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function assertPersonalLimit(User $user, string $entity, ListViewConfigScope $scope): void
    {
        if ($scope !== ListViewConfigScope::Personal) {
            return;
        }

        $limit = ListViewSetting::current()->employees_max_personal_listviews_per_entity;
        if ($limit === null) {
            return;
        }

        $count = ListViewConfig::query()
            ->personal()
            ->forEntity($entity)
            ->where('user_id', $user->id)
            ->count();

        abort_if($count >= $limit, 422, 'The personal list view limit for this list has been reached.');
    }

    private function accessibleConfig(Request $request, int $id): ListViewConfig
    {
        $user = $this->user($request);
        $config = ListViewConfig::query()->findOrFail($id);

        abort_unless(ListViewEntityCatalog::canAccess($user, $config->entity), 403);
        abort_unless($config->isGlobal() || $config->isOwnedBy($user), 404);

        return $config;
    }
}
