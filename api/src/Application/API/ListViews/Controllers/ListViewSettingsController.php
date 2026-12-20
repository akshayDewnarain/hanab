<?php

namespace Application\API\ListViews\Controllers;

use Application\API\ListViews\Requests\UpdateListViewSettingsRequest;
use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Models\ListViewSetting;
use Domain\Support\Http\Controllers\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListViewSettingsController extends BaseController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json([
            'data' => $this->payload($user, ListViewSetting::current()),
        ]);
    }

    public function update(UpdateListViewSettingsRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $settings = ListViewSetting::current();
        $settings->fill($request->validated());
        $settings->save();

        return response()->json([
            'data' => $this->payload($user, $settings->refresh()),
        ]);
    }

    /**
     * @return array<string, bool|int|null>
     */
    private function payload(User $user, ListViewSetting $settings): array
    {
        return [
            ...$settings->toSettingsArray(),
            'can_manage_global' => $user->can(PermissionService::createPermission(ListViewConfig::class))
                || $user->can(PermissionService::updatePermission(ListViewConfig::class)),
        ];
    }
}
