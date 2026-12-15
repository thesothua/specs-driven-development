<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::StoresView->value);
    }

    public function view(User $user, Store $store): bool
    {
        return $user->can(PermissionName::StoresView->value)
            && $user->hasStoreAccess($store);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::StoresManage->value);
    }

    public function update(User $user, Store $store): bool
    {
        return $user->can(PermissionName::StoresManage->value);
    }

    public function toggleStatus(User $user, Store $store): bool
    {
        return $user->can(PermissionName::StoresManage->value);
    }
}
