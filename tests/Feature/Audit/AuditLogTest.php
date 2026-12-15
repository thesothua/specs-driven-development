<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Enums\AuditAction;
use App\Enums\StaffRole;
use App\Livewire\AuditLogs\ViewAuditLogs;
use App\Livewire\Staff\ManageStaff;
use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    /** AC-5.1 */
    public function test_sensitive_operations_create_immutable_audit_logs_without_secrets(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole(StaffRole::Owner->value);

        $store = Store::factory()->create();

        Livewire::actingAs($owner)
            ->test(ManageStaff::class)
            ->call('openCreate')
            ->set('name', 'Sam Cashier')
            ->set('email', 'sam@pos.test')
            ->set('password', 'super-secret-password')
            ->set('role', StaffRole::Cashier->value)
            ->set('selectedStoreIds', [$store->id])
            ->call('save')
            ->assertHasNoErrors();

        $log = AuditLog::query()
            ->where('action', AuditAction::StaffCreated)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($owner->id, $log->actor_id);
        $this->assertSame($store->id, $log->store_id);
        $this->assertArrayNotHasKey('password', $log->new_values ?? []);
        $this->assertStringNotContainsString('super-secret-password', json_encode($log->new_values) ?: '');
    }

    /** AC-5.2 */
    public function test_owner_sees_all_audit_logs_and_manager_sees_only_assigned_store_logs(): void
    {
        $storeA = Store::factory()->create(['name' => 'Alpha Store', 'code' => 'ALPHA']);
        $storeB = Store::factory()->create(['name' => 'Beta Store', 'code' => 'BETA']);

        $owner = User::factory()->create();
        $owner->assignRole(StaffRole::Owner->value);

        $managerA = User::factory()->create();
        $managerA->assignRole(StaffRole::StoreManager->value);
        $managerA->stores()->attach($storeA);

        $logger = app(AuditLogger::class);
        $logger->log(AuditAction::StoreUpdated, $owner, $storeA, $storeA, newValues: ['note' => 'Alpha change']);
        $logger->log(AuditAction::StoreUpdated, $owner, $storeB, $storeB, newValues: ['note' => 'Beta change']);
        $logger->log(AuditAction::LoginFailed, null, null, null, newValues: ['email' => 'unknown@pos.test']);

        Livewire::actingAs($owner)
            ->test(ViewAuditLogs::class)
            ->assertSee('Alpha change')
            ->assertSee('Beta change')
            ->assertSee('unknown@pos.test');

        Livewire::actingAs($managerA)
            ->test(ViewAuditLogs::class)
            ->assertSee('Alpha change')
            ->assertDontSee('Beta change')
            ->assertDontSee('unknown@pos.test');

        Livewire::actingAs($managerA)
            ->test(ViewAuditLogs::class)
            ->set('storeFilter', (string) $storeB->id)
            ->assertForbidden();
    }

    /** AC-5.2 */
    public function test_cashier_cannot_view_audit_logs(): void
    {
        $store = Store::factory()->create();
        $cashier = User::factory()->create();
        $cashier->assignRole(StaffRole::Cashier->value);
        $cashier->stores()->attach($store);

        $this->actingAs($cashier)
            ->get(route('audit-logs.index'))
            ->assertForbidden();
    }

    /** AC-5.3 */
    public function test_audit_log_model_prevents_updates_and_deletes(): void
    {
        $log = AuditLog::factory()->create();

        try {
            $log->update(['new_values' => ['tampered' => true]]);
            $this->fail('Expected LogicException on AuditLog update.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $log->delete();
    }
}
