# Implementation Tasks: [Feature Title]

- **Spec**: [`spec.md`](./spec.md)
- **Plan**: [`plan.md`](./plan.md)
- **Status**: `Not Started` | `In Progress` | `Completed`

> **Rule**: Execute tasks in order. Write tests from the acceptance criteria (`AC-*`) before or alongside each slice, verify every step with `php artisan test --compact`, and format PHP files with `vendor/bin/pint --dirty --format agent`.

---

## Phase 1: Schema, Enums & Models

- [ ] **T-01**: Create enums/value objects (`FR-*`) — `php artisan make:class ...`
- [ ] **T-02**: Create migrations, models, factories, and policies (`FR-*`) — `php artisan make:model -mf ...`
- [ ] **T-03**: Run migrations and inspect schema (`php artisan migrate`, Boost `database-schema`)

## Phase 2: Tests & Domain Logic (Test-First)

- [ ] **T-04**: Create PHPUnit feature/unit test files covering `AC-1.1`..`AC-N` — `php artisan make:test --phpunit ...`
- [ ] **T-05**: Implement Form Requests, Actions/Services, and Controllers mapped to `FR-*`
- [ ] **T-06**: Verify domain and endpoint tests pass (`php artisan test --compact ...`)

## Phase 3: UI (Blade + Tailwind CSS v4)

- [ ] **T-07**: Implement Blade views/components and routes (`AC-*`)
- [ ] **T-08**: Build frontend assets if JS/CSS changed (`npm run build`) and test rendered endpoints

## Phase 4: Spec Traceability & Final Quality Gate

- [ ] **T-09**: Run `vendor/bin/pint --dirty --format agent`
- [ ] **T-10**: Run full relevant PHPUnit suite (`php artisan test --compact`)
- [ ] **T-11**: Audit every `FR-*` and `AC-*` in `spec.md` and update `spec.md` status to `Verified`
