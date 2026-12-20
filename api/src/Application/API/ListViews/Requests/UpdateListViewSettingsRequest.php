<?php

namespace Application\API\ListViews\Requests;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\ListViews\Models\ListViewConfig;
use Domain\Support\Http\Requests\BaseRequest;

class UpdateListViewSettingsRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->can(PermissionService::updatePermission(ListViewConfig::class))
            || $user->can(PermissionService::createPermission(ListViewConfig::class));
    }

    public function rules(): array
    {
        return [
            'employees_can_create_listviews' => ['required', 'boolean'],
            'employees_can_edit_listviews' => ['required', 'boolean'],
            'employees_can_delete_listviews' => ['required', 'boolean'],
            'employees_can_duplicate_listviews' => ['required', 'boolean'],
            'employees_can_customize_columns' => ['required', 'boolean'],
            'employees_can_resize_columns' => ['required', 'boolean'],
            'employees_can_set_default_listview' => ['required', 'boolean'],
            'employees_max_personal_listviews_per_entity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
