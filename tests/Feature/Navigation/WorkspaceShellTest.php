<?php

declare(strict_types=1);

namespace Tests\Feature\Navigation;

use App\Enums\StaffRole;
use App\Models\Register;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DummyUsersSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceShellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    /** AC-6.1 */
    public function test_dashboard_displays_active_store_role_and_authorized_navigation(): void
    {
        $storeA = Store::factory()->create(['name' => 'Central Store', 'code' => 'CENT']);
        $storeB = Store::factory()->create(['name' => 'West Store', 'code' => 'WEST']);
        Register::factory()->for($storeA)->create(['name' => 'POS Desk 1', 'code' => 'DESK-1']);

        $cashier = User::factory()->create(['name' => 'Taylor Cashier']);
        $cashier->assignRole(StaffRole::Cashier->value);
        $cashier->stores()->attach([$storeA->id, $storeB->id]);

        $this->actingAs($cashier)
            ->withSession(['active_store_id' => $storeA->id])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Taylor Cashier')
            ->assertSee('Cashier')
            ->assertSee('Central Store (CENT)')
            ->assertSee('POS Desk 1')
            ->assertSee('Billing Registers')
            ->assertDontSee('Staff &amp; Access', false)
            ->assertDontSee('Audit Logs');

        $owner = User::factory()->create(['name' => 'Morgan Owner']);
        $owner->assignRole(StaffRole::Owner->value);

        $this->actingAs($owner)
            ->withSession(['active_store_id' => $storeA->id])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Morgan Owner')
            ->assertSee('Owner')
            ->assertSee('Stores')
            ->assertSee('Billing Registers')
            ->assertSee('Staff &amp; Access', false)
            ->assertSee('Audit Logs');
    }

    /** AC-6.1 & Livewire full-page routes */
    public function test_authorized_users_can_render_all_livewire_workspace_pages(): void
    {
        $storeA = Store::factory()->create(['name' => 'Central Store', 'code' => 'CENT']);
        $storeB = Store::factory()->create(['name' => 'West Store', 'code' => 'WEST']);
        Register::factory()->for($storeA)->create(['name' => 'POS Desk 1', 'code' => 'DESK-1']);

        $owner = User::factory()->create(['name' => 'Morgan Owner']);
        $owner->assignRole(StaffRole::Owner->value);

        $this->actingAs($owner)
            ->get(route('stores.select'))
            ->assertOk()
            ->assertSee('Select Active Store');

        $this->actingAs($owner)
            ->withSession(['active_store_id' => $storeA->id])
            ->get(route('stores.index'))
            ->assertOk()
            ->assertSee('Central Store');

        $this->actingAs($owner)
            ->withSession(['active_store_id' => $storeA->id])
            ->get(route('registers.index'))
            ->assertOk()
            ->assertSee('POS Desk 1');

        $this->actingAs($owner)
            ->withSession(['active_store_id' => $storeA->id])
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Morgan Owner');

        $this->actingAs($owner)
            ->withSession(['active_store_id' => $storeA->id])
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Audit Logs');
    }

    public function test_owner_without_any_active_stores_is_directed_to_stores_management(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole(StaffRole::Owner->value);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertRedirect(route('stores.index'));

        $this->actingAs($owner)
            ->get(route('stores.index'))
            ->assertOk();
    }

    /** FR-10 */
    public function test_database_seeder_is_idempotent_and_creates_initial_owner_store_and_register(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'owner@pos.local')->firstOrFail();

        $this->assertTrue($owner->isOwner());
        $this->assertTrue($owner->is_active);
        $this->assertSame(1, Store::query()->where('code', 'MAIN')->count());
        $this->assertSame(1, Register::query()->where('code', 'REG-01')->count());
    }

    public function test_dummy_users_seeder_is_idempotent_and_populates_roles_and_store_assignments(): void
    {
        $this->seed(DummyUsersSeeder::class);
        $this->seed(DummyUsersSeeder::class);

        $this->assertSame(8, User::query()->count());
        $this->assertSame(3, Store::query()->count());

        $multiManager = User::query()->where('email', 'manager.multi@pos.local')->firstOrFail();
        $this->assertTrue($multiManager->isStoreManager());
        $this->assertSame(2, $multiManager->stores()->count());

        $inactiveCashier = User::query()->where('email', 'cashier.inactive@pos.local')->firstOrFail();
        $this->assertFalse($inactiveCashier->is_active);
        $this->assertTrue($inactiveCashier->isCashier());

        $unassignedCashier = User::query()->where('email', 'cashier.unassigned@pos.local')->firstOrFail();
        $this->assertSame(0, $unassignedCashier->stores()->count());
    }
}
