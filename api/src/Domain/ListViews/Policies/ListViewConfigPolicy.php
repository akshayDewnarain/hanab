<?php

namespace Domain\ListViews\Policies;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Models\ListViewSetting;
use Domain\ListViews\Support\ListViewEntityCatalog;

class ListViewConfigPolicy
{
    public function viewAny(User $auth): bool
    {
        return true;
    }

    public function view(User $auth, ListViewConfig $config): bool
    {
        if (! ListViewEntityCatalog::canAccess($auth, $config->entity)) {
            return false;
        }

        return $config->isGlobal() || $config->isOwnedBy($auth);
    }

    public function create(User $auth): bool
    {
        return $this->canManageGlobal($auth) || ListViewSetting::current()->employees_can_create_listviews;
    }

    public function update(User $auth, ListViewConfig $config): bool
    {
        if (! $this->view($auth, $config)) {
            return false;
        }

        if ($config->isPersonal()) {
            return $config->isOwnedBy($auth)
                && ($this->canManageGlobal($auth) || ListViewSetting::current()->employees_can_edit_listviews);
        }

        return $auth->can(PermissionService::updatePermission(ListViewConfig::class));
    }

    public function delete(User $auth, ListViewConfig $config): bool
    {
        if (! $this->view($auth, $config)) {
            return false;
        }

        if ($config->isPersonal()) {
            return $config->isOwnedBy($auth)
                && ($this->canManageGlobal($auth) || ListViewSetting::current()->employees_can_delete_listviews);
        }

        return $auth->can(PermissionService::deletePermission(ListViewConfig::class));
    }

    public function duplicate(User $auth, ListViewConfig $config): bool
    {
        return $this->view($auth, $config)
            && ($this->canManageGlobal($auth) || ListViewSetting::current()->employees_can_duplicate_listviews);
    }

    public function setDefault(User $auth, ListViewConfig $config): bool
    {
        return $config->isGlobal()
            && $this->view($auth, $config)
            && $auth->can(PermissionService::updatePermission(ListViewConfig::class));
    }

    public function createGlobal(User $auth): bool
    {
        return $auth->can(PermissionService::createPermission(ListViewConfig::class));
    }

    public function manageSettings(User $auth): bool
    {
        return $this->canManageGlobal($auth);
    }

    private function canManageGlobal(User $auth): bool
    {
        return $auth->can(PermissionService::createPermission(ListViewConfig::class))
            || $auth->can(PermissionService::updatePermission(ListViewConfig::class));
    }
}
