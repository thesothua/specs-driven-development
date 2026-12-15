# Technical Plan: Core Staff Authentication, Roles, Stores & Billing Registers

- **Spec**: [`spec.md`](./spec.md) (`001-core-auth-stores-registers`)
- **Status**: `Completed`
- **Constitution & Architecture**: Verified against [constitution.md](../constitution.md) and [architecture.md](../architecture.md)

---

## 1. Constitution Compliance Gate

- [x] All `[NEEDS CLARIFICATION]` items in `spec.md` are resolved.
- [x] Single-tenant modular monolith boundaries preserved (no multi-tenancy, no React/Vue SPA, no microservices).
- [x] Store-level access control and Spatie RBAC + Policies enforced server-side on every route and Livewire action.
- [x] Multi-step mutations wrapped in `DB::transaction()` with row locking (`lockForUpdate()`) where race conditions exist (last-Owner guard).
- [x] Sensitive operations emit immutable `AuditLog` entries with password fields redacted.
- [x] Migrations are strictly MySQL-compatible (`bigint`, `varchar`, `boolean`, `json`, `timestamp`, composite indexes) and tested via PHPUnit `:memory:` SQLite.
- [x] UI uses reusable Blade + Livewire + Tailwind CSS v4 components.
- [x] Every `AC-*` maps to automated PHPUnit feature/unit tests.

---

## 2. Package & Documentation Verification

- **Packages Required (require user approval of this plan before installing)**:
  - `livewire/livewire`
  - `spatie/laravel-permission`
- **Laravel Boost `search-docs` Findings (`laravel/framework@13.x`)**:
  - Middleware aliases are registered inside `bootstrap/app.php` via `->withMiddleware(fn (Middleware $middleware) => $middleware->alias([...]))`.
  - Route policy middleware uses `->can('ability', Model::class)` or `->middleware('can:ability,param')`.
  - Login rate limiting uses `RateLimiter::for('login', ...)` paired with `->middleware('throttle:login')`.
  - Foreign keys use `$table->foreignId(...)->constrained(...)` with explicit `restrictOnDelete()` / `cascadeOnDelete()` / `nullOnDelete()`.
  - After installing `livewire/livewire` and `spatie/laravel-permission`, re-run `search-docs` scoped to those packages to confirm exact v3/v4 Livewire & v6/v7 Spatie Permission APIs in Laravel 13 before coding!

---

## 3. Data Model & Migrations (MySQL-Compatible)

| Table | Purpose | Key Columns & Constraints | Indexes / Foreign Keys |
| --- | --- | --- | --- |
| `users` (alter) | Staff active state | `is_active` `boolean` default `true` after `password` | `index('is_active')` |
| `stores` | Physical retail stores | `id`, `name` (`varchar(150)`), `code` (`varchar(32)` unique), `address` (`text` nullable), `phone` (`varchar(32)` nullable), `timezone` (`varchar(64)` default `'UTC'`), `is_active` (`boolean` default `true`), `timestamps` | `unique('code')`, `index('is_active')` |
| `registers` | Billing registers per store | `id`, `store_id`, `name` (`varchar(120)`), `code` (`varchar(32)`), `is_active` (`boolean` default `true`), `timestamps` | `foreignId('store_id')->constrained()->restrictOnDelete()`, `unique(['store_id', 'code'])`, `index(['store_id', 'is_active'])` |
| `store_user` | Employee store assignments | `id`, `store_id`, `user_id`, `timestamps` | `foreignId('store_id')->constrained()->cascadeOnDelete()`, `foreignId('user_id')->constrained()->cascadeOnDelete()`, `unique(['store_id', 'user_id'])`, `index(['user_id', 'store_id'])` |
| Spatie tables | Roles & permissions | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Published from `spatie/laravel-permission` |
| `audit_logs` | Immutable security & ops audit log | `id`, `actor_id` nullable, `store_id` nullable, `action` (`varchar(64)`), `auditable_type` (`varchar(120)` nullable), `auditable_id` (`unsignedBigInteger` nullable), `old_values` (`json` nullable), `new_values` (`json` nullable), `ip_address` (`varchar(45)` nullable), `user_agent` (`varchar(512)` nullable), `created_at` (`timestamp` useCurrent) | `foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete()`, `foreignId('store_id')->nullable()->constrained()->nullOnDelete()`, `index('action')`, `index('created_at')`, `index(['store_id', 'created_at'])`, `index(['auditable_type', 'auditable_id'])` |

- **Factories & Seeders**:
  - Update `Database\Factories\UserFactory` with `inactive()` state.
  - Create `StoreFactory` (`inactive()`), `RegisterFactory` (`inactive()`), `AuditLogFactory`.
  - Create `RoleAndPermissionSeeder` (idempotent `firstOrCreate` seeding `Owner`, `Store Manager`, `Cashier` and permissions) and `DatabaseSeeder` (creates initial Owner, sample store/register for local setup only when empty or explicit dev seeding).

---

## 4. Application Architecture (Modular Monolith)

### 4.1 Enums (`app/Enums/`)
- `StaffRole` (`string`-backed): `Owner`, `StoreManager`, `Cashier` (`TitleCase` keys).
- `PermissionName` (`string`-backed): `StoresView`, `StoresManage`, `RegistersView`, `RegistersManage`, `StaffView`, `StaffManage`, `AuditLogsView` (`TitleCase` keys).
- `AuditAction` (`string`-backed): `LoginSucceeded`, `LoginFailed`, `Logout`, `ActiveStoreSwitched`, `StoreCreated`, `StoreUpdated`, `StoreStatusChanged`, `RegisterCreated`, `RegisterUpdated`, `RegisterStatusChanged`, `StaffCreated`, `StaffUpdated`, `StaffStatusChanged`, `StaffRoleChanged`, `StaffStoresUpdated`.

### 4.2 Models & Relationships (`app/Models/`)
- `User`: uses Spatie `HasRoles`, `$fillable` (`name`, `email`, `password`, `is_active`), `casts()` (`is_active => boolean`, `password => hashed`), `stores(): BelongsToMany`, `hasStoreAccess(Store|int $store): bool`, `accessibleActiveStores(): Collection`.
- `Store`: `code` mutator/normalization (trimmed uppercase), `registers(): HasMany`, `users(): BelongsToMany`, `scopeActive()`.
- `Register`: `code` normalization (trimmed uppercase), `store(): BelongsTo`, `scopeActive()`.
- `AuditLog`: `$timestamps = false`, `casts()` (`old_values => array`, `new_values => array`, `created_at => datetime`, `action => AuditAction::class`), `actor(): BelongsTo`, `store(): BelongsTo`, model-level guard blocking `updating`/`deleting` events.

### 4.3 Services & Actions (`app/Services/` & `app/Actions/`)
- `App\Services\Audit\AuditLogger`: `log(AuditAction $action, ?User $actor, ?Store $store = null, ?Model $auditable = null, ?array $oldValues = null, ?array $newValues = null): AuditLog` — strips sensitive keys (`password`, `remember_token`) and reads request IP/User-Agent safely.
- `App\Services\StoreContext\ActiveStoreContext`:
  - `current(): ?Store` — resolves session `active_store_id`, validates store is still active and accessible to the authenticated user; clears stale session key if revoked/deactivated.
  - `resolveAfterLogin(User $user): ?Store` — auto-selects when user has exactly 1 accessible active store; clears otherwise.
  - `switchTo(User $user, Store $store): Store` — validates `$store->is_active` and `$user->hasStoreAccess($store)` (throws `AuthorizationException` otherwise), stores in session, logs `ActiveStoreSwitched`.
  - `clear(): void`.
- `App\Actions\Auth\AuthenticateStaffAction`: validates credentials via `Auth::attempt`, rejects inactive users (logs out if authenticated check fails & records `LoginFailed`), regenerates session, calls `ActiveStoreContext::resolveAfterLogin()`, records `LoginSucceeded`.
- `App\Actions\Auth\LogoutStaffAction`: logs `Logout`, calls `Auth::logout()`, invalidates & regenerates session token.
- `App\Services\Stores\StoreService`: `create`, `update`, `setActive` inside `DB::transaction()` + `AuditLogger`.
- `App\Services\Stores\RegisterService`: `create`, `update`, `setActive` inside `DB::transaction()` + `AuditLogger`.
- `App\Services\Staff\StaffManagementService`:
  - `create`, `update`, `setActive` inside `DB::transaction()`.
  - Enforces Store Manager boundaries server-side (cannot manage non-Cashiers, cannot assign non-Cashier roles, cannot assign/remove stores outside manager's assigned stores).
  - Enforces last-active-Owner lock (`User::role(StaffRole::Owner->value)->where('is_active', true)->lockForUpdate()->count()`) before deactivating or changing role of an Owner.
  - Records `StaffCreated`, `StaffUpdated`, `StaffStatusChanged`, `StaffRoleChanged`, `StaffStoresUpdated`.

### 4.4 Policies & Middleware
- Policies: `StorePolicy`, `RegisterPolicy`, `StaffPolicy` (or `UserPolicy`), `AuditLogPolicy`.
- Middleware registered in `bootstrap/app.php`:
  - `active.user` (`EnsureUserIsActive`): if authenticated user is `!is_active`, logs out, invalidates session, redirects to `login` with error.
  - `store.context` (`EnsureActiveStoreSelected`): checks `ActiveStoreContext::current()`. If null: if user has `Owner` role and zero active stores exist, allow `stores.*` and redirect dashboard to `stores.index` with prompt; if user has accessible active stores, redirect to `stores.select`; if non-Owner has zero accessible active stores, redirect to `stores.unassigned`.
- Routes (`routes/web.php`):
  - `GET /` -> redirects to `login` (or `dashboard` if authenticated)
  - `GET /login`, `POST /login` (`guest`, `throttle:login` limiter: 5/min by `lower(email)|ip`)
  - `POST /logout` (`auth`)
  - `GET /stores/select` (`auth`, `active.user`) — Livewire `StoreSelector`
  - `GET /stores/unassigned` (`auth`, `active.user`) — clear unassigned-store page + logout
  - `GET /dashboard` (`auth`, `active.user`, `store.context`) — POS workspace shell showing active store & active registers
  - `GET /stores` (`auth`, `active.user`, `can:stores.view`) — Livewire `Stores\Index` (Owners reach even before first store exists!)
  - `GET /registers` (`auth`, `active.user`, `store.context`, `can:registers.view`) — Livewire `Registers\Index`
  - `GET /staff` (`auth`, `active.user`, `can:staff.view`) — Livewire `Staff\Index`
  - `GET /audit-logs` (`auth`, `active.user`, `can:audit_logs.view`) — Livewire `AuditLogs\Index`
  - No `/register` routes.

---

## 5. UI Plan (Blade + Livewire + Tailwind CSS v4)

- **Reusable Blade Components (`resources/views/components/`)**:
  - `layouts/app.blade.php` (responsive sidebar/drawer + top bar with active store badge & `StoreSwitcher` Livewire component)
  - `layouts/guest.blade.php` (centered clean POS sign-in shell)
  - `<x-pos.card>`, `<x-pos.button>`, `<x-pos.input>`, `<x-pos.select>`, `<x-pos.badge>`, `<x-pos.alert>`, `<x-pos.modal>`
- **Livewire Components (`app/Livewire/`)**:
  - `StoreContext\StoreSelector` & `StoreContext\StoreSwitcher`
  - `Stores\ManageStores` (create/edit/toggle active modal + search/filter)
  - `Registers\ManageRegisters` (store filter for Owners, active store scope for Managers, create/edit/toggle active modal)
  - `Staff\ManageStaff` (create/edit staff, role dropdown filtered by actor authority, multi-store checkbox assignment filtered by actor authority, active toggle)
  - `AuditLogs\ViewAuditLogs` (paginated filterable log table scoped automatically by Owner vs Store Manager)
- **Guards**: Every Livewire submit button uses `wire:loading.attr="disabled"` and server-side `$this->authorize(...)` inside every Livewire action method (never trusting client state).

---

## 6. Verification & PHPUnit Test Matrix

| Acceptance Criterion | Test File | Test Method(s) | Layer |
| --- | --- | --- | --- |
| `AC-1.1`..`AC-1.6` | `tests/Feature/Auth/StaffAuthenticationTest.php` | `test_active_staff_can_login_and_regenerate_session`, `test_inactive_staff_cannot_login`, `test_failed_login_is_audited_and_rate_limited`, `test_public_registration_is_unavailable`, `test_staff_can_logout_with_audit_log`, `test_deactivated_user_is_logged_out_on_next_request` | Feature |
| `AC-2.1`..`AC-2.4` | `tests/Feature/Stores/StoreContextTest.php` | `test_single_store_employee_auto_selects_active_store_on_login`, `test_multi_store_employee_must_select_store_and_can_switch`, `test_employee_with_no_active_stores_sees_unassigned_screen`, `test_employee_cannot_switch_to_or_access_unassigned_or_inactive_store` | Feature |
| `AC-3.1`..`AC-3.5` | `tests/Feature/Stores/StoreAndRegisterManagementTest.php` | `test_owner_can_create_update_and_deactivate_store`, `test_deactivating_store_clears_stale_active_store_session`, `test_non_owner_cannot_create_or_edit_stores`, `test_owner_and_assigned_manager_can_manage_registers`, `test_register_code_is_unique_per_store_but_reusable_across_stores`, `test_manager_cannot_manage_registers_in_unassigned_store` | Feature |
| `AC-4.1`..`AC-4.4` | `tests/Feature/Staff/StaffManagementTest.php` | `test_owner_can_provision_staff_roles_and_multi_store_assignments`, `test_store_manager_can_only_manage_cashiers_in_assigned_stores`, `test_store_manager_cannot_escalate_roles_or_strip_other_store_assignments`, `test_cashier_cannot_access_staff_management`, `test_last_active_owner_cannot_be_deactivated_or_demoted` | Feature |
| `AC-5.1`..`AC-5.3` | `tests/Feature/Audit/AuditLogTest.php` | `test_sensitive_operations_create_immutable_audit_logs_without_secrets`, `test_owner_sees_all_audit_logs_and_manager_sees_only_assigned_store_logs`, `test_cashier_cannot_view_audit_logs`, `test_audit_log_model_prevents_updates_and_deletes` | Feature |
| `AC-6.1` | `tests/Feature/Navigation/WorkspaceShellTest.php` | `test_dashboard_displays_active_store_role_and_authorized_navigation` | Feature |

---

## 7. Risks, Rollback & Notes

- **Migrations**: All new tables and the `users.is_active` column have clean `down()` methods; MySQL 8/5.7 compatible (`json` / `varchar` lengths kept within InnoDB index byte limits).
- **Livewire Authorization**: Because Livewire public properties can be inspected and actions replayed directly, every Livewire action method (`save`, `toggleStatus`, `switchStore`, `mount`) MUST invoke Policy / Service authorization checks using database-backed models rather than trusting client IDs.
- **N+1 Prevention**: Staff listings eager-load `roles` and `stores`; Register listings eager-load `store`; AuditLog listings eager-load `actor` and `store`.
