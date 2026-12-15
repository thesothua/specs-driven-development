<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditAction: string
{
    case LoginSucceeded = 'auth.login_succeeded';
    case LoginFailed = 'auth.login_failed';
    case Logout = 'auth.logout';
    case ActiveStoreSwitched = 'store_context.switched';
    case StoreCreated = 'store.created';
    case StoreUpdated = 'store.updated';
    case StoreStatusChanged = 'store.status_changed';
    case RegisterCreated = 'register.created';
    case RegisterUpdated = 'register.updated';
    case RegisterStatusChanged = 'register.status_changed';
    case StaffCreated = 'staff.created';
    case StaffUpdated = 'staff.updated';
    case StaffStatusChanged = 'staff.status_changed';
    case StaffRoleChanged = 'staff.role_changed';
    case StaffStoresUpdated = 'staff.stores_updated';

    public function label(): string
    {
        return match ($this) {
            self::LoginSucceeded => 'Login Succeeded',
            self::LoginFailed => 'Login Failed',
            self::Logout => 'Logout',
            self::ActiveStoreSwitched => 'Active Store Switched',
            self::StoreCreated => 'Store Created',
            self::StoreUpdated => 'Store Updated',
            self::StoreStatusChanged => 'Store Status Changed',
            self::RegisterCreated => 'Register Created',
            self::RegisterUpdated => 'Register Updated',
            self::RegisterStatusChanged => 'Register Status Changed',
            self::StaffCreated => 'Staff Created',
            self::StaffUpdated => 'Staff Updated',
            self::StaffStatusChanged => 'Staff Status Changed',
            self::StaffRoleChanged => 'Staff Role Changed',
            self::StaffStoresUpdated => 'Staff Stores Updated',
        };
    }
}
