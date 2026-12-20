<?php

namespace Application\API\ListViews\Controllers;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Models\ListViewPreference;
use Domain\ListViews\Models\ListViewSetting;
use Domain\ListViews\Support\ListViewEntityCatalog;
use Domain\Support\Http\Controllers\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ListViewPreferenceController extends BaseController
{
    public function show(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $validated = $request->validate([
            'entity' => ['required', 'string', Rule::in(ListViewEntityCatalog::entities())],
        ]);
        abort_unless(ListViewEntityCatalog::canAccess($user, $validated['entity']), 403);

        $preference = ListViewPreference::query()
            ->where('user_id', $user->id)
            ->where('entity', $validated['entity'])
            ->first();

        $configId = $preference?->list_view_config_id;
        if ($configId !== null) {
            $accessible = ListViewConfig::query()
                ->accessibleBy($user)
                ->forEntity($validated['entity'])
                ->whereKey($configId)
                ->exists();
            if (! $accessible) {
                $preference?->update(['list_view_config_id' => null]);
                $configId = null;
            }
        }

        return response()->json([
            'data' => [
                'entity' => $validated['entity'],
                'list_view_config_id' => $configId,
                'explicit' => $preference !== null,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $validated = $request->validate([
            'entity' => ['required', 'string', Rule::in(ListViewEntityCatalog::entities())],
            'list_view_config_id' => ['nullable', 'integer'],
        ]);
        abort_unless(ListViewEntityCatalog::canAccess($user, $validated['entity']), 403);
        $canManage = $user->can(PermissionService::createPermission(ListViewConfig::class))
            || $user->can(PermissionService::updatePermission(ListViewConfig::class));
        abort_unless($canManage || ListViewSetting::current()->employees_can_set_default_listview, 403);

        $configId = $validated['list_view_config_id'] ?? null;
        if ($configId !== null) {
            $config = ListViewConfig::query()
                ->accessibleBy($user)
                ->forEntity($validated['entity'])
                ->whereKey($configId)
                ->first();
            abort_unless($config instanceof ListViewConfig, 422);
        }

        $preference = ListViewPreference::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'entity' => $validated['entity'],
            ],
            [
                'list_view_config_id' => $configId,
            ],
        );

        return response()->json([
            'data' => [
                'entity' => $preference->entity,
                'list_view_config_id' => $preference->list_view_config_id,
                'explicit' => true,
            ],
        ]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
