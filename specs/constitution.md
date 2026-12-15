# Project Constitution: Single-Tenant Retail Point of Sale (POS)

- **Version**: `1.0.0`
- **Status**: `Active`
- **Project Type**: Modern, scalable, single-tenant retail Point of Sale (POS) system supporting multiple stores and billing registers within one business.
- **Applies To**: All feature specifications (`spec.md`), technical implementation plans (`plan.md`), task checklists (`tasks.md`), application source code, database migrations, UI components, and automated tests in this repository.

---

## 1. System Scope & Architectural Identity

### 1.1 Business Model
- This application serves **one retail business** operating **one or more physical stores**, each with **one or more billing registers** and assigned staff.
- All stores, registers, products, inventory levels, customers, shifts, sales, and settings belong to that single business and reside in **one centralized database**.

### 1.2 Architectural Style
- **Single Laravel Application**: Deploy and maintain a single unified Laravel codebase.
- **Modular Monolith**: Organize business capabilities into cohesive domain modules (e.g., Stores & Registers, Staff & Access, Catalog & Pricing, Inventory, Checkout & Payments, Shifts & Cash Drawer, Settings & Audit) with clear boundaries inside the monolith.
- **Server-Driven Full-Stack UI**: Render pages and interactive POS register workflows using **Laravel Blade**, **Livewire**, and **Tailwind CSS** compiled through Vite.

### 1.3 Hard Architectural Non-Goals (Prohibited)
- **NO Multi-Tenancy**: Do NOT implement tenant provisioning, tenant isolation layers, subdomain tenant routing, SaaS subscription billing, or tenant-specific databases.
- **NO Separate Frontend SPA**: Do NOT introduce React, Vue, or a standalone frontend application.
- **NO Microservices**: Do NOT split domains into separate network services, distributed message brokers, or overengineered infrastructure.
- **NO Overengineering**: Do NOT introduce speculative abstractions (such as generic repository wrappers over Eloquent, CQRS/event-sourcing ceremony, or premature plugin architectures) where straightforward, well-structured Laravel services, actions, policies, and models solve the problem cleanly.

---

## 2. Technology Stack

| Layer | Mandated Stack | Repository Alignment Note |
| --- | --- | --- |
| **Backend Framework** | Laravel 12 | *Repo initialized with `laravel/framework` `13.47.0` (`^13.17` in `composer.json`); verify exact APIs against the installed framework via Laravel Boost `search-docs` unless explicitly aligned to Laravel 12.* |
| **Language** | PHP 8.3+ | *PHP `8.5.4` active; `^8.3` configured in `composer.json`.* |
| **Server Templates & Interactivity** | Laravel Blade + Livewire | *Blade + Vite active; `livewire/livewire` is not yet installed (install only when feature planning/implementation approves).* |
| **Styling** | Tailwind CSS | *Tailwind CSS `^4.0.0` (`@tailwindcss/vite`) configured in `package.json`.* |
| **Database** | MySQL (single centralized DB) | *Local `.env` currently uses `sqlite` until MySQL connection is configured; keep migrations relational and MySQL-compatible.* |
| **Authorization** | Spatie Laravel Permission | *`spatie/laravel-permission` is not yet installed (install only when feature planning/implementation approves).* |
| **Automated Testing** | Pest or PHPUnit | *`phpunit/phpunit` `12.5.48` is currently installed and active; follow the installed test runner unless explicitly migrated.* |
| **Code Quality** | Laravel Pint | *`laravel/pint` `1.32.4` installed.* |

---

## 3. Mandatory Development Principles

### Principle 1 — Clean Architecture & SOLID Principles
- Design classes and modules around single, well-defined responsibilities (`S`), extensible strategies via focused contracts only where real variants exist (`O`/`L`), small role-specific interfaces (`I`), and constructor dependency injection (`D`).
- Keep dependencies pointing inward toward domain services/models; infrastructure and HTTP concerns MUST NOT leak into core financial or inventory rules.

### Principle 2 — Separation of Controllers, Services, Models & Business Logic
- **Controllers & Livewire Components** handle HTTP/UI state, request validation, authorization checks, and delegating to domain services/actions—never multi-step business logic or raw multi-table transactions.
- **Form Requests** (or dedicated Livewire validation objects) enforce input structure and rules before business execution.
- **Domain Services / Actions** encapsulate cohesive use cases (e.g., completing a sale, opening/closing a register shift, processing a refund, adjusting store stock).
- **Eloquent Models** own table mapping, relationships, attribute casts, backed enums, and reusable query scopes—not orchestrating payments, HTTP concerns, or cross-domain workflows.

### Principle 3 — Laravel Coding Standards & Best Practices
- Follow idiomatic Laravel conventions, explicit PHP 8.3+ parameter and return type declarations, constructor property promotion, backed PHP enums (`TitleCase` keys), curly braces on all control structures, and `vendor/bin/pint --dirty --format agent` formatting.
- Use Laravel generators (`php artisan make:... --no-interaction`), named routes (`route()`), Eloquent casts, and eager loading. Verify version-specific APIs with Laravel Boost `search-docs` before writing framework-sensitive code.

### Principle 4 — Secure Authentication & Role-Based Authorization
- All operational POS routes and Livewire actions MUST require authenticated staff accounts and explicit **Spatie Laravel Permission** roles/permissions paired with Laravel Policies.
- Enforce authorization server-side on every request and every Livewire action (never rely solely on hiding buttons in Blade views).
- Sensitive actions (voids, refunds, price overrides, discretionary discounts, manual stock adjustments, shift force-close, business setting changes) MUST check dedicated permissions or manager-override authorization.

### Principle 5 — Store-Level Access Control for Employees
- Every employee account MUST be explicitly assigned to one or more authorized stores (unless granted business-wide administrative permission).
- Active store context MUST be validated server-side against the authenticated user's assigned stores on every store-scoped read, query, register shift, inventory movement, and checkout request.
- An employee MUST NEVER be able to view, ring sales on, adjust inventory for, or close registers in an unassigned store via parameter tampering or direct ID guessing.

### Principle 6 — Reusable Blade & Livewire Components
- Build consistent UI primitives (buttons, modals, form inputs, numeric keypads, currency badges, confirmation dialogs, data tables, receipt layouts) as reusable Blade components (`<x-...>`) and modular Livewire components.
- Keep Blade views free of database queries and complex calculation logic; pass prepared view data or computed properties with predictable performance.

### Principle 7 — Accurate Financial Calculations & Rounding
- Never use floating-point (`float`/`double`) arithmetic for money, tax, or discount calculations.
- Store and compute monetary values in **integer minor units** (e.g., cents/paise) or exact decimal storage (`DECIMAL`) paired with integer minor-unit / arbitrary-precision arithmetic, applying a single documented rounding mode (e.g., half-up) defined in business settings/specs.
- Completed orders and order line items MUST persist immutable snapshots of item name, SKU, unit price, tax rate, discount amount, tax amount, and line total as of checkout time—later catalog or tax edits MUST NEVER retroactively alter historical orders or receipts.

### Principle 8 — Inventory Consistency & Stock Validation
- Track inventory per **store** (each store maintains its own stock level for shared catalog products).
- Every stock change (sale deduction, void/return restock, purchase receipt, stock count adjustment, store transfer) MUST be recorded in an append-only **stock movement ledger** alongside the updated store stock balance.
- Validate stock availability at checkout and before completion according to the configured negative-stock rule; never allow silent inventory drift or untracked direct column edits.

### Principle 9 — Database Transactions & Concurrency Protection
- All multi-step state mutations—especially checkout completion, payment recording, inventory deduction, shift open/close, cash movements, and voids/refunds—MUST execute inside `DB::transaction()`.
- Acquire row-level locks (`lockForUpdate()`) in a deterministic lock order on contested records (store stock rows, active register shifts, order status transitions, sequential receipt counters) to prevent race conditions and negative-stock overselling under concurrent register requests.

### Principle 10 — Duplicate Payment & Transaction Prevention
- Every checkout submission, payment capture, refund, and critical mutation MUST protect against double-clicks, network retries, and concurrent submissions using **idempotency keys** (backed by unique database constraints) and Livewire submit/loading guards.
- Enforce strict order and payment state transitions (e.g., an already `completed` or `voided` order MUST NOT accept duplicate finalization or duplicate tender settlement).

### Principle 11 — Simple, Responsive & Human-Friendly POS Interfaces
- Prioritize speed, clarity, and low cashier cognitive load: keyboard and barcode-scanner friendly input focus, clear item/cart totals, touch-friendly controls for tablets, responsive layouts across desktop/tablet/mobile via Tailwind CSS, and unambiguous error/confirmation feedback.
- Design the billing screen to complete standard checkouts in minimal steps without cluttered menus or modal fatigue.

### Principle 12 — Centralized & Configurable Business Settings
- Business-wide and store-level configuration (business name, tax identification, currency code/symbol/minor precision, tax calculation mode, rounding rule, receipt header/footer, negative-stock policy, shift requirements) MUST live in a centralized, cached, versioned/audited settings module—never hardcoded across controllers, Livewire components, or Blade views.

### Principle 13 — Audit Logging for Sensitive Operations
- Maintain an immutable audit log capturing `actor_id`, `store_id`, `register_id` (when applicable), action type, target entity/ID, before/after values, reason/notes, request metadata, and timestamp.
- Mandatory audited events include: authentication failures/lockouts, role/permission changes, store assignment edits, price overrides, discretionary discounts, order voids/refunds, manual stock adjustments, cash drawer paid-in/paid-out, shift close variances, and business setting updates.

### Principle 14 — Automated Testing for Business-Critical Functionality
- Write automated PHPUnit (or Pest if explicitly adopted) tests for every business-critical workflow and invariant:
  - Monetary, tax, discount, and rounding calculations (unit + feature tests).
  - Store-level access control and role/permission enforcement (negative & positive authorization tests).
  - Transactional checkout, stock deduction, stock rollback on failure, and concurrency/idempotency protections.
  - Shift lifecycle and cash reconciliation variance math.
- All relevant tests and Pint formatting MUST pass before any feature is marked complete.

### Principle 15 — Performance, Scalability & Maintainability
- Design MySQL schemas with appropriate composite indexes for high-frequency POS queries (barcode/SKU lookup, store stock lookup, receipt number lookup, store + date order reporting, audit log filtering).
- Eliminate N+1 queries via explicit eager loading, keep Livewire component payloads small (avoid serializing large collections), paginate administrative tables/reports, and keep modules cleanly decoupled for long-term maintainability.

### Principle 16 — Spec-Driven Development & Requirement Traceability
- Every feature or behavioral change MUST proceed sequentially through:
  1. **Specification (`specs/NNN-slug/spec.md`)**: User scenarios, numbered acceptance criteria (`AC-*`), functional requirements (`FR-*`), edge cases, and resolved `[NEEDS CLARIFICATION]` questions.
  2. **Technical Plan (`specs/NNN-slug/plan.md`)**: Constitution compliance check, MySQL schema/migrations, module & Livewire/Blade architecture, and PHPUnit/Pest test matrix mapping every `AC-*`.
  3. **Task Checklist (`specs/NNN-slug/tasks.md`)**: Ordered, verifiable tasks traced to `FR-*` and `AC-*`.
  4. **Test-First Implementation & Audit**: Write/run tests covering `AC-*`, verify Pint formatting, and confirm 100% traceability before marking the spec `Verified`.
- No feature implementation may begin without an approved specification, technical implementation plan, and task list.

---

## 4. Governance & Compliance Gates

### 4.1 Pre-Implementation Gate
Before writing application code or installing new packages for any feature:
1. Confirm the feature has an approved `spec.md` with zero unresolved `[NEEDS CLARIFICATION]` markers.
2. Confirm `plan.md` satisfies all 16 Mandatory Development Principles and introduces zero prohibited architectural patterns (no multi-tenancy, no React/Vue SPA, no microservices).
3. Confirm `tasks.md` breaks the work into ordered verifiable steps mapped to `FR-*` and `AC-*`.

### 4.2 Amendment Policy
- This constitution is the highest-precedence project artifact for architecture and engineering standards.
- Any modification to the technology stack, architectural boundaries, or mandatory principles requires an explicit constitution update approved by the project owner before dependent specs or code diverge.

### 4.3 Pending Store Domain Clarifications (For Feature Specs)
Before finalizing feature specifications that depend on store operating rules, confirm these business settings with the stakeholder:
- [ ] `[NEEDS CLARIFICATION]`: **Currency & Precision** — Default business currency (e.g., USD, INR, EUR) and decimal places (2 decimals vs 0/3).
- [ ] `[NEEDS CLARIFICATION]`: **Tax Model** — Tax-exclusive (added at checkout) vs tax-inclusive (embedded in shelf price), and single vs multi-rate tax rules.
- [ ] `[NEEDS CLARIFICATION]`: **Negative Inventory Rule** — Strictly block checkout when store stock is insufficient, or allow override/negative stock with warning?
- [ ] `[NEEDS CLARIFICATION]`: **Register Shift Enforcement** — Must a cashier have an open register shift before ringing up a sale?
- [ ] `[NEEDS CLARIFICATION]`: **Initial Payment Tenders & Receipt Format** — Cash, card/external terminal, split payments, store credit/gift cards, and browser print vs thermal receipt formatting.
