# Implementation Tasks: Core Staff Authentication, Roles, Stores & Billing Registers

- **Spec**: [`spec.md`](./spec.md)
- **Plan**: [`plan.md`](./plan.md)
- **Status**: `Completed`

> **Rule**: Do not execute Phase 1+ until the user approves `spec.md`, `plan.md`, `tasks.md`, and installing `livewire/livewire` + `spatie/laravel-permission`.

---

## Phase 0: Approved Dependencies & Docs Verification

- [x] **T-01**: Install `livewire/livewire` and `spatie/laravel-permission`, publish Spatie migrations/config, and query Laravel Boost `search-docs` for installed package versions.

## Phase 1: Schema, Enums, Models & Seeding

- [x] **T-02**: Create backed enums `StaffRole`, `PermissionName`, and `AuditAction` (`TitleCase` keys) (`FR-4`, `FR-9`).
- [x] **T-03**: Create MySQL-compatible migrations for `users.is_active`, `stores`, `registers`, `store_user`, and `audit_logs` (`FR-2`, `FR-5`, `FR-6`, `FR-7`, `FR-9`).
- [x] **T-04**: Implement `Store`, `Register`, `AuditLog`, and update `User` model (Spatie `HasRoles`, store relationships, immutability guards on `AuditLog`).
- [x] **T-05**: Create factories (`StoreFactory`, `RegisterFactory`, `AuditLogFactory`, `UserFactory::inactive`) and `RoleAndPermissionSeeder` + `DatabaseSeeder` (`FR-4`, `FR-10`).

## Phase 2: Services, Policies, Middleware & Auth (Test-First)

- [x] **T-06**: Implement `AuditLogger` and `ActiveStoreContext` services (`FR-5`, `FR-9`).
- [x] **T-07**: Implement `StorePolicy`, `RegisterPolicy`, `UserPolicy`, `AuditLogPolicy` (`FR-4`, `FR-5`).
- [x] **T-08**: Implement `EnsureUserIsActive` and `EnsureActiveStoreSelected` middleware and register aliases + `login` `RateLimiter` (`FR-2`, `FR-3`, `FR-5`).
- [x] **T-09**: Implement `AuthenticateStaffAction`, `LogoutStaffAction`, login/logout routes + Form Request, and write/pass `StaffAuthenticationTest` (`AC-1.1`..`AC-1.6`).
- [x] **T-10**: Implement `StoreService`, `RegisterService`, and `StaffManagementService` with `DB::transaction()` and last-active-Owner `lockForUpdate()` guard (`FR-6`..`FR-9`).

## Phase 3: Reusable UI & Livewire Components

- [x] **T-11**: Create Tailwind CSS v4 guest/app Blade layouts and reusable `<x-pos.*>` UI components (`AC-6.1`).
- [x] **T-12**: Implement `StoreSelector`, `StoreSwitcher`, and dashboard shell; write/pass `StoreContextTest` and `WorkspaceShellTest` (`AC-2.1`..`AC-2.4`, `AC-6.1`).
- [x] **T-13**: Implement `ManageStores` and `ManageRegisters` Livewire components; write/pass `StoreAndRegisterManagementTest` (`AC-3.1`..`AC-3.5`).
- [x] **T-14**: Implement `ManageStaff` Livewire component; write/pass `StaffManagementTest` (`AC-4.1`..`AC-4.4`).
- [x] **T-15**: Implement `ViewAuditLogs` Livewire component; write/pass `AuditLogTest` (`AC-5.1`..`AC-5.3`).

## Phase 4: Final Quality & Spec Traceability Gate

- [x] **T-16**: Run `npm run build` and verify compiled Tailwind CSS v4 + Livewire asset loading.
- [x] **T-17**: Run `vendor/bin/pint --dirty --format agent` on all modified/created PHP files.
- [x] **T-18**: Run full `php artisan test --compact` suite and verify all `AC-*` pass with zero skipped assertions.
- [x] **T-19**: Audit every `FR-*` and `AC-*` in `spec.md`, update `spec.md` and `plan.md` statuses to `Verified` / `Completed`.
