<?php

declare(strict_types=1);

namespace App\Enums;

enum PermissionName: string
{
    case StoresView = 'stores.view';
    case StoresManage = 'stores.manage';
    case RegistersView = 'registers.view';
    case RegistersManage = 'registers.manage';
    case StaffView = 'staff.view';
    case StaffManage = 'staff.manage';
    case AuditLogsView = 'audit_logs.view';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $permission): string => $permission->value,
            self::cases(),
        );
    }
}
