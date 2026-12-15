<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Models\Register;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyUsersSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleAndPermissionSeeder::class);

        $mainStore = Store::query()->firstOrCreate(
            ['code' => 'MAIN'],
            [
                'name' => 'Main Store',
                'address' => '100 Market Street',
                'phone' => '+1-555-0100',
                'timezone' => 'UTC',
                'is_active' => true,
            ],
        );

        $downtownStore = Store::query()->firstOrCreate(
            ['code' => 'DOWNTOWN'],
            [
                'name' => 'Downtown Branch',
                'address' => '250 Center Avenue',
                'phone' => '+1-555-0200',
                'timezone' => 'UTC',
                'is_active' => true,
            ],
        );

        Store::query()->firstOrCreate(
            ['code' => 'OUTLET'],
            [
                'name' => 'Warehouse Outlet',
                'address' => '900 Industrial Park',
                'phone' => '+1-555-0300',
                'timezone' => 'UTC',
                'is_active' => false,
            ],
        );

        Register::query()->firstOrCreate(
            ['store_id' => $mainStore->id, 'code' => 'REG-01'],
            ['name' => 'Register 1', 'is_active' => true],
        );

        Register::query()->firstOrCreate(
            ['store_id' => $mainStore->id, 'code' => 'REG-02'],
            ['name' => 'Express Counter 2', 'is_active' => true],
        );

        Register::query()->firstOrCreate(
            ['store_id' => $downtownStore->id, 'code' => 'REG-01'],
            ['name' => 'Downtown Till 1', 'is_active' => true],
        );

        $dummyStaff = [
            [
                'name' => 'POS Owner',
                'email' => 'owner@pos.local',
                'role' => StaffRole::Owner,
                'is_active' => true,
                'stores' => [],
            ],
            [
                'name' => 'Maya Patel',
                'email' => 'manager.main@pos.local',
                'role' => StaffRole::StoreManager,
                'is_active' => true,
                'stores' => [$mainStore->id],
            ],
            [
                'name' => 'Marcus Chen',
                'email' => 'manager.multi@pos.local',
                'role' => StaffRole::StoreManager,
                'is_active' => true,
                'stores' => [$mainStore->id, $downtownStore->id],
            ],
            [
                'name' => 'Alex Rivera',
                'email' => 'cashier.main@pos.local',
                'role' => StaffRole::Cashier,
                'is_active' => true,
                'stores' => [$mainStore->id],
            ],
            [
                'name' => 'Priya Nair',
                'email' => 'cashier.downtown@pos.local',
                'role' => StaffRole::Cashier,
                'is_active' => true,
                'stores' => [$downtownStore->id],
            ],
            [
                'name' => 'Samira Khan',
                'email' => 'cashier.multi@pos.local',
                'role' => StaffRole::Cashier,
                'is_active' => true,
                'stores' => [$mainStore->id, $downtownStore->id],
            ],
            [
                'name' => 'Noah Brooks',
                'email' => 'cashier.unassigned@pos.local',
                'role' => StaffRole::Cashier,
                'is_active' => true,
                'stores' => [],
            ],
            [
                'name' => 'Former Staff',
                'email' => 'cashier.inactive@pos.local',
                'role' => StaffRole::Cashier,
                'is_active' => false,
                'stores' => [$mainStore->id],
            ],
        ];

        $passwordHash = Hash::make('password');

        foreach ($dummyStaff as $staff) {
            $user = User::query()->firstOrCreate(
                ['email' => $staff['email']],
                [
                    'name' => $staff['name'],
                    'password' => $passwordHash,
                    'email_verified_at' => now(),
                    'is_active' => $staff['is_active'],
                ],
            );

            $user->syncRoles([$staff['role']->value]);
            $user->stores()->sync($staff['stores']);
        }
    }
}
