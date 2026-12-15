<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\AuditAction;
use App\Enums\StaffRole;
use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    /** AC-1.1 */
    public function test_active_staff_can_login_and_regenerate_session(): void
    {
        $store = Store::factory()->create();
        $user = User::factory()->create([
            'email' => 'cashier@pos.test',
            'password' => Hash::make('secret-pass'),
        ]);
        $user->assignRole(StaffRole::Cashier->value);
        $user->stores()->attach($store);

        $previousSessionId = session()->getId();

        $response = $this->post(route('login.store'), [
            'email' => 'cashier@pos.test',
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousSessionId, session()->getId());

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'store_id' => $store->id,
            'action' => AuditAction::LoginSucceeded->value,
        ]);
    }

    /** AC-1.2 */
    public function test_inactive_staff_cannot_login(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'inactive@pos.test',
            'password' => Hash::make('secret-pass'),
        ]);
        $user->assignRole(StaffRole::Cashier->value);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'inactive@pos.test',
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'action' => AuditAction::LoginFailed->value,
        ]);
    }

    /** AC-1.3 */
    public function test_failed_login_is_audited_and_rate_limited(): void
    {
        $user = User::factory()->create([
            'email' => 'manager@pos.test',
            'password' => Hash::make('correct-password'),
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'manager@pos.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => 'manager@pos.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);

        $this->assertGuest();
        $this->assertSame(
            5,
            AuditLog::query()
                ->where('actor_id', $user->id)
                ->where('action', AuditAction::LoginFailed)
                ->count(),
        );
    }

    /** AC-1.4 */
    public function test_public_registration_is_unavailable(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Intruder',
            'email' => 'intruder@pos.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();
    }

    /** AC-1.5 */
    public function test_staff_can_logout_with_audit_log(): void
    {
        $store = Store::factory()->create();
        $user = User::factory()->create();
        $user->assignRole(StaffRole::Cashier->value);
        $user->stores()->attach($store);

        $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'store_id' => $store->id,
            'action' => AuditAction::Logout->value,
        ]);
    }

    /** AC-1.6 */
    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $store = Store::factory()->create();
        $user = User::factory()->create();
        $user->assignRole(StaffRole::Cashier->value);
        $user->stores()->attach($store);

        $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('dashboard'))
            ->assertOk();

        $user->update(['is_active' => false]);

        $this->actingAs($user->fresh())
            ->withSession(['active_store_id' => $store->id])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
