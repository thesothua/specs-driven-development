# Feature Specification: Core Staff Authentication, Roles, Stores & Billing Registers

- **Spec ID**: `001-core-auth-stores-registers`
- **Status**: `Verified`
- **Owner**: Project Owner
- **Constitution Check**: Aligns with [constitution.md](../constitution.md) (Principles 1–6, 9, 11, 13–16)
- **Depends On**: None (Foundational Core Feature)

---

## 1. Problem & Goal

A single-tenant retail business operating multiple physical stores and billing registers needs secure staff authentication, role-based permissions, store-level employee access boundaries, store/register administration, and an immutable audit trail before any inventory, shift, or checkout features can run safely.

---

## 2. Actors & Permissions

| Actor | Capabilities & Boundaries |
| --- | --- |
| **Owner** | Full business-wide access across all stores, billing registers, staff accounts, role assignments, and audit logs. |
| **Store Manager** | Operates only within assigned active stores; can manage billing registers, manage Cashier accounts assigned to those stores, switch active store among assigned stores, and view audit logs for those stores. Cannot create/modify unassigned stores, assign `Owner`/`Store Manager` roles, or access unassigned store data. |
| **Cashier** | Authenticates, operates within an assigned active store (switching between assigned active stores if assigned to multiple), and views active billing registers in the active store. Cannot manage stores, registers, staff, roles, or audit logs. |

---

## 3. User Scenarios & Acceptance Criteria

### Scenario 1: Staff Authentication & Session Lifecycle (Priority: P1)

**Story**: As a POS staff member, I want to sign in securely with my email and password and sign out cleanly, while deactivated or brute-force attempts are blocked, so that only authorized employees can access the POS system.

- **AC-1.1**: Given an active staff account, when the employee submits valid email and password credentials, then they are authenticated, their session is regenerated, and they are directed into the POS workspace (or store selection if multiple active stores apply).
- **AC-1.2**: Given an inactive (deactivated) staff account, when valid credentials are submitted, then authentication is rejected with a clear error message and no authenticated session is created.
- **AC-1.3**: Given invalid credentials, when sign-in is attempted, then authentication fails without revealing whether the email exists, a failed-login audit entry is recorded, and repeated failed attempts are rate-limited.
- **AC-1.4**: Public self-registration is unavailable; unauthenticated visitors cannot register new staff accounts.
- **AC-1.5**: Given an authenticated staff member, when they sign out, then their session is invalidated and a logout audit entry is recorded.
- **AC-1.6**: Given a currently authenticated staff member whose account is deactivated by an authorized administrator, when that user makes their next authenticated request, then their session is terminated and they are redirected to sign in.

### Scenario 2: Active Store Context & Store-Level Access Control (Priority: P1)

**Story**: As an employee or administrator, I want my active store context established and strictly enforced on every store-scoped operation, so that staff can only view and act within stores they are authorized for.

- **AC-2.1**: Given a non-Owner employee assigned to exactly one active store, when they sign in, then that store is automatically set as their active store context.
- **AC-2.2**: Given an employee with access to multiple active stores (or an Owner when multiple active stores exist), when they sign in without an active store selected, then they must select an active store before accessing store-scoped workspace pages, and they can switch between their authorized active stores while signed in.
- **AC-2.3**: Given a non-Owner employee with zero active assigned stores, when they access store-scoped workspace pages, then access is blocked with a clear unassigned-store notice and an option to sign out.
- **AC-2.4**: Given an employee who is not assigned to Store B (or Store B is inactive for non-admin operational context), when they attempt to switch their active store to Store B or manage/access resources belonging to Store B, then the server rejects the request as unauthorized.

### Scenario 3: Multi-Store & Billing Register Management (Priority: P1)

**Story**: As an Owner or Store Manager, I want to create, update, and deactivate stores and billing registers without deleting historical records, so that retail locations and checkout terminals stay accurate over time.

- **AC-3.1**: Given an Owner, when they create or update a store (name, unique store code, address, phone, timezone, active status), then the store is saved and visible in the store directory; Store Managers and Cashiers cannot create or edit stores.
- **AC-3.2**: Given an Owner, when they deactivate a store, then the store is marked inactive (never hard-deleted), excluded from active operational selection, and any user session currently pointing to that store has its active store context cleared on next request.
- **AC-3.3**: Given an Owner (for any store) or a Store Manager (for an assigned store only), when they create, update, deactivate, or reactivate a billing register (name, store-unique register code, active status), then the register is persisted and scoped to that store.
- **AC-3.4**: Given two stores (Store A and Store B), when creating registers, then duplicate register codes within the same store are rejected while identical register codes across different stores are allowed.
- **AC-3.5**: Given a Store Manager assigned only to Store A, when they attempt to view, create, update, or toggle a billing register belonging to Store B, then the server denies the action.

### Scenario 4: Staff Provisioning, Roles & Store Assignments (Priority: P1)

**Story**: As an Owner or Store Manager, I want to manage staff accounts, roles, and store assignments within my authority, so that every employee has least-privilege permissions and store boundaries.

- **AC-4.1**: Given an Owner, when they create or update a staff account, assign one of the three roles (`Owner`, `Store Manager`, `Cashier`), assign zero or more stores, or deactivate/reactivate the account, then the changes take effect immediately.
- **AC-4.2**: Given a Store Manager, when they create or update a staff account, then they may only manage `Cashier`-role accounts and may only assign/unassign stores that the Store Manager themselves is assigned to; attempting to assign `Owner`/`Store Manager`, modify an `Owner`/`Store Manager` account, or assign an unauthorized store is rejected.
- **AC-4.3**: Given a Cashier, when they attempt to access staff, role, or store management operations, then access is denied.
- **AC-4.4**: Given the sole remaining active Owner account, when that Owner attempts to deactivate themselves or change their own role away from `Owner`, then the system blocks the action to prevent business lockout.

### Scenario 5: Foundational Immutable Audit Log (Priority: P2)

**Story**: As an Owner or Store Manager, I want sensitive security and configuration operations recorded immutably, so that I can trace who changed access, stores, or registers and when.

- **AC-5.1**: The system records an immutable audit entry (actor, store context when applicable, action, target entity, before/after changes, request IP/user-agent, timestamp) for: successful login, failed login, logout, active store switches, store creation/updates/status changes, register creation/updates/status changes, and staff creation/updates/status/role/store-assignment changes.
- **AC-5.2**: Given an Owner, when they view the audit log, then they can inspect and filter events across all stores and global actions; given a Store Manager, when they view the audit log, then they see only events scoped to their assigned stores; given a Cashier, access to audit logs is denied.
- **AC-5.3**: Audit log records cannot be modified or deleted through any UI or application action.

### Scenario 6: Responsive POS Shell & Navigation (Priority: P2)

**Story**: As a staff member on desktop or tablet, I want a clean, responsive workspace header showing my role, active store, store switcher, and authorized navigation, so I can operate smoothly without clutter.

- **AC-6.1**: Authenticated workspace pages display the current user's name and role, the active store name (with store switcher when >1 active store is accessible), and navigation items filtered by the user's permissions.

---

## 4. Functional Requirements

- **FR-1**: The system MUST authenticate staff via email and password only and MUST NOT expose public user registration.
- **FR-2**: The system MUST support activating and deactivating staff accounts and block login or active sessions for inactive users.
- **FR-3**: The system MUST rate-limit repeated failed login attempts by email and IP address.
- **FR-4**: The system MUST seed and enforce three default roles (`Owner`, `Store Manager`, `Cashier`) with granular permissions for stores, registers, staff, and audit logs.
- **FR-5**: The system MUST allow assigning employees to zero, one, or multiple stores and validate active store access server-side on every store-scoped request and interactive action.
- **FR-6**: The system MUST enforce store uniqueness of store `code` globally and register `code` uniqueness per store.
- **FR-7**: The system MUST support soft-deactivation (`is_active = false`) instead of destructive deletion for stores, registers, and staff accounts.
- **FR-8**: The system MUST prevent deactivating or demoting the last active `Owner`.
- **FR-9**: The system MUST record immutable audit log entries inside the same logical workflow for all security, store, register, and staff mutations (excluding passwords/secrets from stored payloads).
- **FR-10**: The system MUST provide an initial bootstrap mechanism (database seeder) to create the default roles/permissions and an initial Owner account for fresh installations.

---

## 5. Domain Rules & Edge Cases

- **Secret Redaction**: Audit payloads for staff creation/password updates MUST NEVER store plain or hashed password values.
- **Concurrency on Last-Owner Protection**: Checking and updating the last active Owner MUST guard against concurrent demotion/deactivation races.
- **Session Store Invalidation**: If a user's active store is deactivated or removed from their assignments while signed in, the next request MUST clear the stale store selection and re-route through store context resolution.
- **Store Manager Scope Edge Case**: If a Cashier works in Store A and Store B, and Store Manager M manages only Store A, Manager M MUST NOT modify or strip the Cashier's assignment to Store B (Manager M may only manage assignments within Manager M's own stores, or cannot revoke stores outside their scope).
- **Edge Cases**:
  - Store code / register code normalization (trimmed, case-consistent uniqueness).
  - Switching active store when only 1 store is assigned or target store is inactive.
  - Viewing dashboard when an Owner has zero stores created yet (must allow reaching Stores management to create the first store!).

---

## 6. Out of Scope

- Shift open/close workflows and cash drawer counts (deferred to `003-register-shifts`).
- Centralized business settings for currency, tax rates, and receipt headers (deferred to `002-business-settings`).
- Product catalog, store stock balances, and checkout billing (deferred to `004` and `005`).
- Quick Cashier PIN switching, password-reset email delivery, and two-factor authentication (not included in `001` baseline).

---

## 7. Open Questions (`[NEEDS CLARIFICATION]`)

- None — all Feature `001` domain rules are resolved.

---

## 8. Success Criteria

- [x] Every `AC-*` (`AC-1.1` through `AC-6.1`) passes automated PHPUnit tests.
- [x] Every `FR-*` (`FR-1` through `FR-10`) is verified without violating [constitution.md](../constitution.md).
- [x] Zero unresolved `[NEEDS CLARIFICATION]` markers remain.
