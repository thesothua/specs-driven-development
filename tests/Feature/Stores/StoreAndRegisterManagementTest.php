<?php

declare(strict_types=1);

namespace Tests\Feature\Stores;

use App\Enums\AuditAction;
use App\Enums\StaffRole;
use App\Livewire\Registers\ManageRegisters;
use App\Livewire\Stores\ManageStores;
use App\Models\Register;
use App\Models\Store;
use App\Models\User;
use App\Services\Stores\StoreService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StoreAndRegisterManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    /** AC-3.1 & AC-3.2 */
    public function test_owner_can_create_update_and_deactivate_store(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole(StaffRole::Owner->value);

        Livewire::actingAs($owner)
            ->test(ManageStores::class)
            ->call('openCreate')
            ->set('name', 'Flagship Store')
            ->set('code', 'flag-01')
            ->set('timezone', 'UTC')
            ->set('isActive', true)
            ->call('save')
            ->assertHasNoErrors();

        $store = Store::query()->where('code', 'FLAG-01')->firstOrFail();

        $this->assertSame('Flagship Store', $store->name);
        $this->assertTrue($store->is_active);

        Livewire::actingAs($owner)
            ->test(ManageStores::class)
            ->call('openEdit', $store->id)
            ->set('name', 'Flagship Updated')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Flagship Updated', $store->fresh()->name);

        Livewire::actingAs($owner)
            ->test(ManageStores::class)
            ->call('toggleStatus', $store->id);

        $this->assertFalse($store->fresh()->is_active);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $owner->id,
            'store_id' => $store->id,
            'action' => AuditAction::StoreStatusChanged->value,
        ]);
    }

    /** AC-3.2 */
    public function test_deactivating_store_clears_stale_active_store_session(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole(StaffRole::Owner->value);

        $storeA = Store::factory()->create();
        $storeB = Store::factory()->create();

        $cashier = User::factory()->create();
        $cashier->assignRole(StaffRole::Cashier->value);
        $cashier->stores()->attach([$storeA->id, $storeB->id]);

        app(StoreService::class)->setActive($owner, $storeA, false);

        $this->actingAs($cashier)
            ->withSession(['active_store_id' => $storeA->id])
            ->get(route('dashboard'))
            ->assertRedirect(route('stores.select'));

        $this->assertNull(session('active_store_id'));
    }

    /** AC-3.1 */
    public function test_non_owner_cannot_create_or_edit_stores(): void
    {
        $store = Store::factory()->create();
        $manager = User::factory()->create();
        $manager->assignRole(StaffRole::StoreManager->value);
        $manager->stores()->attach($store);

        $cashier = User::factory()->create();
        $cashier->assignRole(StaffRole::Cashier->value);
        $cashier->stores()->attach($store);

        $this->actingAs($cashier)
            ->get(route('stores.index'))
            ->assertForbidden();

        Livewire::actingAs($manager)
            ->test(ManageStores::class)
            ->call('openCreate')
            ->assertForbidden();

        Livewire::actingAs($manager)
            ->test(ManageStores::class)
            ->call('openEdit', $store->id)
            ->assertForbidden();
    }

    /** AC-3.3 & AC-3.4 */
    public function test_owner_and_assigned_manager_can_manage_registers_and_codes_are_scoped_per_store(): void
    {
        $storeA = Store::factory()->create(['code' => 'STORE-A']);
        $storeB = Store::factory()->create(['code' => 'STORE-B']);

        $manager = User::factory()->create();
        $manager->assignRole(StaffRole::StoreManager->value);
        $manager->stores()->attach($storeA);

        $owner = User::factory()->create();
        $owner->assignRole(StaffRole::Owner->value);

        $this->withSession(['active_store_id' => $storeA->id]);

        Livewire::actingAs($manager)
            ->test(ManageRegisters::class)
            ->call('openCreate')
            ->set('formStoreId', $storeA->id)
            ->set('name', 'Front Counter')
            ->set('code', 'reg-01')
            ->call('save')
            ->assertHasNoErrors();

        // Duplicate code in same store fails validation.
        $this->withSession(['active_store_id' => $storeA->id]);

        Livewire::actingAs($manager)
            ->test(ManageRegisters::class)
            ->call('openCreate')
            ->set('formStoreId', $storeA->id)
            ->set('name', 'Another Counter')
            ->set('code', 'REG-01')
            ->call('save')
            ->assertHasErrors(['code']);

        // Identical code in a different store is permitted.
        $this->withSession(['active_store_id' => $storeB->id]);

        Livewire::actingAs($owner)
            ->test(ManageRegisters::class)
            ->call('openCreate')
            ->set('formStoreId', $storeB->id)
            ->set('name', 'Branch Counter')
            ->set('code', 'REG-01')
            ->call('save')
            ->assertHasNoErrors();

        $registerA = Register::query()->where('store_id', $storeA->id)->where('code', 'REG-01')->firstOrFail();

        $this->withSession(['active_store_id' => $storeA->id]);

        Livewire::actingAs($manager)
            ->test(ManageRegisters::class)
            ->call('toggleStatus', $registerA->id);

        $this->assertFalse($registerA->fresh()->is_active);
    }

    /** AC-3.5 */
    public function test_manager_cannot_manage_registers_in_unassigned_store(): void
    {
        $storeA = Store::factory()->create();
        $storeB = Store::factory()->create();
        $registerB = Register::factory()->for($storeB)->create();

        $manager = User::factory()->create();
        $manager->assignRole(StaffRole::StoreManager->value);
        $manager->stores()->attach($storeA);

        $this->withSession(['active_store_id' => $storeA->id]);

        Livewire::actingAs($manager)
            ->test(ManageRegisters::class)
            ->set('formStoreId', $storeB->id)
            ->set('name', 'Unauthorized Register')
            ->set('code', 'REG-99')
            ->call('save')
            ->assertForbidden();

        Livewire::actingAs($manager)
            ->test(ManageRegisters::class)
            ->call('openEdit', $registerB->id)
            ->assertForbidden();

        Livewire::actingAs($manager)
            ->test(ManageRegisters::class)
            ->call('toggleStatus', $registerB->id)
            ->assertForbidden();
    }
}
