---
name: spec-driven-development
description: >-
  Guides the Spec-Driven Development (SDD) lifecycle for this Laravel POS project:
  writing feature specifications, resolving ambiguities, creating technical plans,
  generating ordered task checklists, and implementing features test-first against
  acceptance criteria. Use whenever starting a new feature, changing domain behavior,
  modifying specs in specs/, or asked to spec, plan, or implement a feature.
---

# Spec-Driven Development (SDD) Workflow

Every non-trivial feature or behavioral change in this Laravel POS project flows through **Specify -> Clarify -> Plan -> Tasks -> Implement & Verify**.

## Governing Documents

Before writing any spec, plan, or code, consult:

1. [specs/constitution.md](../../../specs/constitution.md) — non-negotiable engineering principles, POS invariants, and stack constraints.
2. [specs/architecture.md](../../../specs/architecture.md) — bounded contexts, core domain entities, Laravel structure, and feature roadmap.

## Feature Directory Convention

Store each feature specification bundle under `specs/NNN-feature-slug/` (zero-padded 3-digit sequence, e.g. `specs/001-auth-roles-shifts/`):

```text
specs/NNN-feature-slug/
├── spec.md    # WHAT & WHY (from specs/_templates/spec-template.md)
├── plan.md    # HOW (from specs/_templates/plan-template.md)
└── tasks.md   # Ordered execution checklist (from specs/_templates/tasks-template.md)
```

## Phase 1: Specify (`spec.md`)

1. Pick the next sequence number (`001`, `002`, ...) under `specs/`.
2. Copy the structure of [specs/_templates/spec-template.md](../../../specs/_templates/spec-template.md) into `specs/NNN-feature-slug/spec.md`.
3. Write clear user scenarios with numbered acceptance criteria (`AC-1.1`, `AC-1.2`, ...) and functional requirements (`FR-1`, `FR-2`, ...).
4. Keep `spec.md` **technology-agnostic**: focus on business behavior, POS edge cases (rounding, taxes, concurrency, permissions, audit trail), and out-of-scope boundaries.
5. Tag any unresolved business question with `[NEEDS CLARIFICATION]: ...`.

## Phase 2: Clarify

- Never guess ambiguous business rules (such as tax-inclusive vs tax-exclusive pricing, negative inventory policy, refund rules, or currency precision).
- Ask the user to resolve every `[NEEDS CLARIFICATION]` marker before drafting `plan.md`.
- Record the user's answers directly in `spec.md` (and `specs/constitution.md` if project-wide) and mark resolved items `[x]`.

## Phase 3: Plan (`plan.md`)

1. Confirm all `[NEEDS CLARIFICATION]` markers in `spec.md` are resolved and the spec aligns with `specs/constitution.md`.
2. Activate `laravel-best-practices` and `testing-best-practices` skills, and query Laravel Boost `search-docs` for any version-specific Laravel 13 / Tailwind v4 APIs.
3. Inspect existing tables via Boost `database-schema` and sibling code before designing changes.
4. Author `specs/NNN-feature-slug/plan.md` using [specs/_templates/plan-template.md](../../../specs/_templates/plan-template.md):
   - Map every `FR-*` to concrete migrations, models, enums, form requests, actions, controllers, policies, and Blade views.
   - Map every `AC-*` to specific PHPUnit test files and test methods.

## Phase 4: Tasks (`tasks.md`)

1. Author `specs/NNN-feature-slug/tasks.md` using [specs/_templates/tasks-template.md](../../../specs/_templates/tasks-template.md).
2. Break implementation into small, ordered, independently verifiable tasks referencing `FR-*` and `AC-*` IDs.

## Phase 5: Implement & Verify

1. Use Laravel generators (`php artisan make:model`, `php artisan make:test --phpunit`, etc.) with `--no-interaction`.
2. Write PHPUnit tests for the target `AC-*` cases first (or alongside the vertical slice) so tests verify actual contracts.
3. Implement the slice following `plan.md`, `specs/constitution.md`, and `laravel-best-practices`.
4. Check off each task in `tasks.md` as it is completed and verified.
5. Run formatting and tests after changes:
   - `vendor/bin/pint --dirty --format agent`
   - `php artisan test --compact` (narrow scope first, then full relevant suite)
   - `npm run build` if frontend assets (`resources/css`, `resources/js`, or Vite-bundled views) changed.
6. Audit the implementation against every `FR-*` and `AC-*` in `spec.md`. Update `spec.md` status to `Verified` only when all acceptance criteria pass without skipped assertions.

## Handling Changes to Existing Features

- **Do not drift from specs silently.** Update the feature's `spec.md` (or create a new numbered amendment/feature spec) and `plan.md` *before* changing application behavior.
- For bug fixes that enforce an already-specified `FR-*` or `AC-*`, add a regression test referencing that `AC-*` ID and fix the implementation.
