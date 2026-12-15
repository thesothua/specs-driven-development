<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Register;
use App\Models\Store;
use App\Models\User;

class RegisterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::RegistersView->value);
    }

    public function view(User $user, Register $register): bool
    {
        return $user->can(PermissionName::RegistersView->value)
            && $user->hasStoreAccess($register->store_id);
    }

    public function createForStore(User $user, Store $store): bool
    {
        return $user->can(PermissionName::RegistersManage->value)
            && $user->hasStoreAccess($store);
    }

    public function update(User $user, Register $register): bool
    {
        return $user->can(PermissionName::RegistersManage->value)
            && $user->hasStoreAccess($register->store_id);
    }

    public function toggleStatus(User $user, Register $register): bool
    {
        return $user->can(PermissionName::RegistersManage->value)
            && $user->hasStoreAccess($register->store_id);
    }
}
