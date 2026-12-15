# Technical Plan: [Feature Title]

- **Spec**: [`spec.md`](./spec.md) (`NNN-short-slug`)
- **Status**: `Draft` | `Approved` | `In Progress` | `Completed`
- **Constitution & Architecture**: Verified against [constitution.md](../constitution.md) and [architecture.md](../architecture.md)

> **Rule**: Translate the approved `spec.md` into a concrete Laravel implementation plan (**HOW**). Verify installed package APIs with Laravel Boost `search-docs` before locking syntax.

---

## 1. Constitution Compliance Gate

- [ ] All `[NEEDS CLARIFICATION]` items in `spec.md` are resolved.
- [ ] Single-tenant modular monolith boundaries preserved (no multi-tenancy, no React/Vue SPA, no microservices).
- [ ] Store-level access control and Spatie RBAC + Policies enforced server-side.
- [ ] Monetary values stored and calculated without floating-point arithmetic.
- [ ] Multi-step mutations wrapped in `DB::transaction()` with row locking (`lockForUpdate()`) and idempotency protections where applicable.
- [ ] Sensitive operations emit immutable audit log records.
- [ ] Migrations are strictly MySQL-compatible and verified under PHPUnit `:memory:` SQLite.
- [ ] UI uses reusable Blade + Livewire + Tailwind CSS v4 components.
- [ ] Every `AC-*` maps to automated PHPUnit tests.

## 2. Package & Documentation Verification

- **Dependencies Needed** (require explicit approval before `composer require` / `npm install`):
  - `[None | package/name]`
- **Laravel Boost `search-docs` queries checked**:
  - `[topic query]` — [key finding or version constraint]

## 3. Data Model & Migrations (MySQL-Compatible)

| Table / Model | Purpose | Key Columns & Constraints | Indexes / Foreign Keys |
| --- | --- | --- | --- |
| `[table_name]` | [purpose] | `[columns, types, defaults]` | `[indexes, FKs]` |

- **Factories & Seeders**: [New or updated factories/states/seeders]

## 4. Application Architecture (Modular Monolith)

- **Routes & Middleware**: [Named routes, HTTP verbs, auth/store middleware]
- **Permissions & Policies**: [Spatie permissions/roles + Policy methods + store-access check]
- **Form Requests**: [Validation rules and authorization hooks]
- **Services / Actions**: [Single-responsibility classes in `app/Services/...` or `app/Actions/...`]
- **Controllers / Livewire Components**: [Thin orchestration layer delegating to Services/Actions]
- **Models / Casts / Enums**: [Backed enums (`TitleCase` keys), casts, relationships, scopes]
- **Audit Events**: [Actions recorded to audit log]

## 5. UI Plan (Blade + Livewire + Tailwind CSS v4)

- **Reusable Blade Components**: [`<x-...>` components]
- **Livewire Components**: [Interactive components and double-submit/loading guards]
- **POS Ergonomics & Responsiveness**: [Keyboard/barcode focus, tablet/desktop layout, contrast]

## 6. Verification & PHPUnit Test Matrix

| Acceptance Criterion | Test File | Test Method(s) | Layer |
| --- | --- | --- | --- |
| `AC-1.1` | `tests/Feature/...Test.php` | `test_...` | Feature |
| `AC-1.2` | `tests/Feature/...Test.php` | `test_...` | Feature |
| [Pure calculation] | `tests/Unit/...Test.php` | `test_...` | Unit |

## 7. Risks, Rollback & Notes

- [Migration reversibility, concurrency locks, N+1 query checks]
