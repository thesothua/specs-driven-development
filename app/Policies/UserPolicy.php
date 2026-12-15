<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(PermissionName::StaffView->value);
    }

    public function view(User $actor, User $target): bool
    {
        if (! $actor->can(PermissionName::StaffView->value)) {
            return false;
        }

        if ($actor->isOwner()) {
            return true;
        }

        if (! $actor->isStoreManager() || ! $target->isCashier()) {
            return false;
        }

        $actorStoreIds = $actor->stores()->pluck('stores.id')->all();

        return $target->stores()->whereIn('stores.id', $actorStoreIds)->exists();
    }

    public function create(User $actor): bool
    {
        return $actor->can(PermissionName::StaffManage->value);
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->can(PermissionName::StaffManage->value)) {
            return false;
        }

        if ($actor->isOwner()) {
            return true;
        }

        if (! $actor->isStoreManager() || ! $target->isCashier()) {
            return false;
        }

        $actorStoreIds = $actor->stores()->pluck('stores.id')->all();

        return $target->stores()->whereIn('stores.id', $actorStoreIds)->exists();
    }

    public function toggleStatus(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }
}
