<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::AuditLogsView->value);
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        if (! $user->can(PermissionName::AuditLogsView->value)) {
            return false;
        }

        if ($user->isOwner()) {
            return true;
        }

        return $auditLog->store_id !== null && $user->hasStoreAccess($auditLog->store_id);
    }
}
