# Technical Plan: [Feature Title]

- **Spec**: [`spec.md`](./spec.md) (`NNN-short-slug`)
- **Status**: `Draft` | `Approved` | `In Progress` | `Completed`
- **Constitution & Architecture**: Verified against [constitution.md](../constitution.md) and [architecture.md](../architecture.md)

> **Rule**: Translate the approved `spec.md` into a concrete Laravel implementation plan (**HOW**). Verify installed package APIs with Laravel Boost `search-docs` before locking syntax.

---

## 1. Constitution Compliance Gate

- [ ] All `[NEEDS CLARIFICATION]` items in `spec.md` are resolved.
- [ ] Monetary values stored and calculated in integer minor units (no floats).
- [ ] Inventory/financial mutations run inside database transactions with appropriate locking.
- [ ] Authorization enforced via Policies / middleware / Form Requests.
- [ ] UI uses Blade + Tailwind CSS v4 + Vite (plus optional Alpine.js if needed).
- [ ] New behavior is covered by PHPUnit feature tests (and unit tests for pure domain logic).

## 2. Package & Documentation Verification

- **Laravel Boost `search-docs` queries checked**:
  - `[topic query]` — [key finding or version constraint]

## 3. Data Model & Migrations

| Table / Model | Purpose | Key Columns & Constraints | Indexes / Foreign Keys |
| --- | --- | --- | --- |
| `[table_name]` | [purpose] | `[columns, types, defaults]` | `[indexes, FKs]` |

- **Factories & Seeders**: [New or updated factories/states/seeders]

## 4. Application Architecture (Laravel Modules)

- **Routes**: [Named routes, HTTP verbs, middleware]
- **Form Requests**: [Validation rules and authorization hooks]
- **Controllers**: [Thin controllers delegating to Actions/Services]
- **Actions / Domain Services**: [Single-responsibility classes in `app/Actions/...` or `app/Services/...`]
- **Models / Casts / Enums / Policies**: [Enums, casts, relationships, policies]

## 5. UI Plan (Blade + Tailwind CSS v4)

- **Views / Components**: [Blade views and reusable `<x-...>` components]
- **Interactivity**: [Server round-trips, form submissions, optional Alpine.js state]
- **Accessibility & POS Ergonomics**: [Keyboard shortcuts, focus management, contrast, mobile/tablet layout]

## 6. Verification & PHPUnit Test Matrix

| Acceptance Criterion | Test File | Test Method(s) | Layer |
| --- | --- | --- | --- |
| `AC-1.1` | `tests/Feature/...Test.php` | `test_...` | Feature |
| `AC-1.2` | `tests/Feature/...Test.php` | `test_...` | Feature |
| [Domain rule] | `tests/Unit/...Test.php` | `test_...` | Unit |

## 7. Risks, Rollback & Notes

- [Migration reversibility, data backfill, performance/N+1 considerations]
