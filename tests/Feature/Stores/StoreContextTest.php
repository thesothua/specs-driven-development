<?php

declare(strict_types=1);

namespace Tests\Feature\Stores;

use App\Enums\AuditAction;
use App\Enums\StaffRole;
use App\Livewire\StoreContext\StoreSelector;
use App\Livewire\StoreContext\StoreSwitcher;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class StoreContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    /** AC-2.1 */
    public function test_single_store_employee_auto_selects_active_store_on_login(): void
    {
        $store = Store::factory()->create(['name' => 'Downtown Branch']);
        $user = User::factory()->create([
            'email' => 'single@pos.test',
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole(StaffRole::Cashier->value);
        $user->stores()->attach($store);

        $this->post(route('login.store'), [
            'email' => 'single@pos.test',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame($store->id, session('active_store_id'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Downtown Branch');
    }

    /** AC-2.2 */
    public function test_multi_store_employee_must_select_store_and_can_switch(): void
    {
        $storeA = Store::factory()->create(['name' => 'North Store', 'code' => 'NORTH']);
        $storeB = Store::factory()->create(['name' => 'South Store', 'code' => 'SOUTH']);

        $user = User::factory()->create([
            'email' => 'multi@pos.test',
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole(StaffRole::Cashier->value);
        $user->stores()->attach([$storeA->id, $storeB->id]);

        $this->post(route('login.store'), [
            'email' => 'multi@pos.test',
            'password' => 'password123',
        ])->assertRedirect(route('stores.select'));

        $this->get(route('dashboard'))->assertRedirect(route('stores.select'));

        Livewire::actingAs($user)
            ->test(StoreSelector::class)
            ->call('selectStore', $storeA->id)
            ->assertRedirect(route('dashboard'));

        $this->assertSame($storeA->id, session('active_store_id'));

        Livewire::actingAs($user)
            ->test(StoreSwitcher::class)
            ->call('switchStore', $storeB->id)
            ->assertRedirect(route('dashboard'));

        $this->assertSame($storeB->id, session('active_store_id'));

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'store_id' => $storeB->id,
            'action' => AuditAction::ActiveStoreSwitched->value,
        ]);
    }

    /** AC-2.3 */
    public function test_employee_with_no_active_stores_sees_unassigned_screen(): void
    {
        $inactiveStore = Store::factory()->inactive()->create();
        $user = User::factory()->create();
        $user->assignRole(StaffRole::Cashier->value);
        $user->stores()->attach($inactiveStore);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('stores.unassigned'));

        $this->actingAs($user)
            ->get(route('stores.unassigned'))
            ->assertOk()
            ->assertSee('No Active Store Assigned');
    }

    /** AC-2.4 */
    public function test_employee_cannot_switch_to_or_access_unassigned_or_inactive_store(): void
    {
        $assignedStore = Store::factory()->create();
        $unassignedStore = Store::factory()->create();
        $inactiveAssignedStore = Store::factory()->inactive()->create();

        $user = User::factory()->create();
        $user->assignRole(StaffRole::Cashier->value);
        $user->stores()->attach([$assignedStore->id, $inactiveAssignedStore->id]);

        $this->withSession(['active_store_id' => $assignedStore->id]);

        Livewire::actingAs($user)
            ->test(StoreSwitcher::class)
            ->call('switchStore', $unassignedStore->id)
            ->assertForbidden();

        $this->withSession(['active_store_id' => $assignedStore->id]);

        Livewire::actingAs($user)
            ->test(StoreSwitcher::class)
            ->call('switchStore', $inactiveAssignedStore->id)
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['active_store_id' => $unassignedStore->id])
            ->get(route('dashboard'))
            ->assertRedirect(route('stores.select'));
    }
}
