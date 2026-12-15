<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Models\Register;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleAndPermissionSeeder::class);

        $owner = User::query()->firstOrCreate(
            ['email' => 'owner@pos.local'],
            [
                'name' => 'POS Owner',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        if (! $owner->hasRole(StaffRole::Owner->value)) {
            $owner->assignRole(StaffRole::Owner->value);
        }

        if (Store::query()->count() === 0) {
            $store = Store::query()->create([
                'name' => 'Main Store',
                'code' => 'MAIN',
                'timezone' => 'UTC',
                'is_active' => true,
            ]);

            Register::query()->create([
                'store_id' => $store->id,
                'name' => 'Register 1',
                'code' => 'REG-01',
                'is_active' => true,
            ]);
        }

        if (app()->environment('local')) {
            $this->call(DummyUsersSeeder::class);
        }
    }
}
