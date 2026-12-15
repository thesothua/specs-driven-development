<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PermissionName;
use App\Enums\StaffRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionName::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        $owner = Role::findOrCreate(StaffRole::Owner->value, 'web');
        $owner->syncPermissions(PermissionName::values());

        $storeManager = Role::findOrCreate(StaffRole::StoreManager->value, 'web');
        $storeManager->syncPermissions([
            PermissionName::StoresView->value,
            PermissionName::RegistersView->value,
            PermissionName::RegistersManage->value,
            PermissionName::StaffView->value,
            PermissionName::StaffManage->value,
            PermissionName::AuditLogsView->value,
        ]);

        $cashier = Role::findOrCreate(StaffRole::Cashier->value, 'web');
        $cashier->syncPermissions([
            PermissionName::RegistersView->value,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
