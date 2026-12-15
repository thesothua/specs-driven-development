<?php

declare(strict_types=1);

namespace Tests\Feature\Staff;

use App\Enums\AuditAction;
use App\Enums\StaffRole;
use App\Livewire\Staff\ManageStaff;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    /** AC-4.1 */
    public function test_owner_can_provision_staff_roles_and_multi_store_assignments(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole(StaffRole::Owner->value);

        $storeA = Store::factory()->create();
        $storeB = Store::factory()->create();

        Livewire::actingAs($owner)
            ->test(ManageStaff::class)
            ->call('openCreate')
            ->set('name', 'Jordan Manager')
            ->set('email', 'jordan@pos.test')
            ->set('password', 'password123')
            ->set('role', StaffRole::StoreManager->value)
            ->set('selectedStoreIds', [$storeA->id, $storeB->id])
            ->set('isActive', true)
            ->call('save')
            ->assertHasNoErrors();

        $created = User::query()->where('email', 'jordan@pos.test')->firstOrFail();

        $this->assertTrue($created->isStoreManager());
        $this->assertEqualsCanonicalizing([$storeA->id, $storeB->id], $created->stores()->pluck('stores.id')->all());

        Livewire::actingAs($owner)
            ->test(ManageStaff::class)
            ->call('toggleStatus', $created->id);

        $this->assertFalse($created->fresh()->is_active);
    }

    /** AC-4.2 */
    public function test_store_manager_can_only_manage_cashiers_in_assigned_stores_and_preserves_external_stores(): void
    {
        $storeA = Store::factory()->create();
        $storeB = Store::factory()->create();

        $manager = User::factory()->create();
        $manager->assignRole(StaffRole::StoreManager->value);
        $manager->stores()->attach($storeA);

        Livewire::actingAs($manager)
            ->test(ManageStaff::class)
            ->call('openCreate')
            ->set('name', 'Alex Cashier')
            ->set('email', 'alex@pos.test')
            ->set('password', 'password123')
            ->set('role', StaffRole::Cashier->value)
            ->set('selectedStoreIds', [$storeA->id])
            ->call('save')
            ->assertHasNoErrors();

        $cashier = User::query()->where('email', 'alex@pos.test')->firstOrFail();
        $cashier->stores()->attach($storeB);

        // Manager edits Alex in Store A: Store B assignment must remain intact.
        Livewire::actingAs($manager)
            ->test(ManageStaff::class)
            ->call('openEdit', $cashier->id)
            ->set('name', 'Alex Updated')
            ->set('selectedStoreIds', [$storeA->id])
            ->call('save')
            ->assertHasNoErrors();

        $cashier->refresh();
        $this->assertSame('Alex Updated', $cashier->name);
        $this->assertEqualsCanonicalizing([$storeA->id, $storeB->id], $cashier->stores()->pluck('stores.id')->all());
    }

    /** AC-4.2 */
    public function test_store_manager_cannot_escalate_roles_or_assign_unmanaged_stores_or_edit_other_managers(): void
    {
        $storeA = Store::factory()->create();
        $storeB = Store::factory()->create();

        $manager = User::factory()->create();
        $manager->assignRole(StaffRole::StoreManager->value);
        $manager->stores()->attach($storeA);

        $otherManager = User::factory()->create();
        $otherManager->assignRole(StaffRole::StoreManager->value);
        $otherManager->stores()->attach($storeA);

        $unassignedCashier = User::factory()->create();
        $unassignedCashier->assignRole(StaffRole::Cashier->value);
        $unassignedCashier->stores()->attach($storeB);

        // Cannot assign Store Manager or Owner role.
        Livewire::actingAs($manager)
            ->test(ManageStaff::class)
            ->call('openCreate')
            ->set('name', 'Escalation Attempt')
            ->set('email', 'escalate@pos.test')
            ->set('password', 'password123')
            ->set('role', StaffRole::Owner->value)
            ->set('selectedStoreIds', [$storeA->id])
            ->call('save')
            ->assertForbidden();

        // Cannot assign Store B.
        Livewire::actingAs($manager)
            ->test(ManageStaff::class)
            ->call('openCreate')
            ->set('name', 'Cross Store Attempt')
            ->set('email', 'cross@pos.test')
            ->set('password', 'password123')
            ->set('role', StaffRole::Cashier->value)
            ->set('selectedStoreIds', [$storeB->id])
            ->call('save')
            ->assertForbidden();

        // Creating a Cashier without any store fails validation.
        Livewire::actingAs($manager)
            ->test(ManageStaff::class)
            ->call('openCreate')
            ->set('name', 'Missing Store Cashier')
            ->set('email', 'missing-store@pos.test')
            ->set('password', 'password123')
            ->set('role', StaffRole::Cashier->value)
            ->set('selectedStoreIds', [])
            ->call('save')
            ->assertHasErrors(['selectedStoreIds']);

        // Cannot edit another Store Manager or Cashier outside managed stores.
        Livewire::actingAs($manager)
            ->test(ManageStaff::class)
            ->call('openEdit', $otherManager->id)
            ->assertForbidden();

        Livewire::actingAs($manager)
            ->test(ManageStaff::class)
            ->call('openEdit', $unassignedCashier->id)
            ->assertForbidden();
    }

    /** AC-4.3 */
    public function test_cashier_cannot_access_staff_management(): void
    {
        $store = Store::factory()->create();
        $cashier = User::factory()->create();
        $cashier->assignRole(StaffRole::Cashier->value);
        $cashier->stores()->attach($store);

        $this->actingAs($cashier)
            ->get(route('staff.index'))
            ->assertForbidden();
    }

    /** AC-4.4 */
    public function test_last_active_owner_cannot_be_deactivated_or_demoted(): void
    {
        $soleOwner = User::factory()->create();
        $soleOwner->assignRole(StaffRole::Owner->value);

        Livewire::actingAs($soleOwner)
            ->test(ManageStaff::class)
            ->call('toggleStatus', $soleOwner->id)
            ->assertSee('sole remaining active Owner');

        $this->assertTrue($soleOwner->fresh()->is_active);

        Livewire::actingAs($soleOwner)
            ->test(ManageStaff::class)
            ->call('openEdit', $soleOwner->id)
            ->set('role', StaffRole::StoreManager->value)
            ->call('save')
            ->assertHasErrors(['role']);

        $this->assertTrue($soleOwner->fresh()->isOwner());

        // When a second active Owner exists, demotion/deactivation succeeds.
        $secondOwner = User::factory()->create();
        $secondOwner->assignRole(StaffRole::Owner->value);

        Livewire::actingAs($secondOwner)
            ->test(ManageStaff::class)
            ->call('toggleStatus', $soleOwner->id)
            ->assertHasNoErrors();

        $this->assertFalse($soleOwner->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $secondOwner->id,
            'auditable_id' => $soleOwner->id,
            'action' => AuditAction::StaffStatusChanged->value,
        ]);
    }
}
