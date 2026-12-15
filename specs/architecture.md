# POS Domain Architecture & Specification Roadmap

- **Status**: `Active Baseline`
- **Governed By**: [constitution.md](./constitution.md)

---

## 1. Architectural Style

This application is a **single-tenant retail POS modular monolith** built on **Laravel 13**, serving **multiple physical stores and billing registers** from **one centralized relational database** (MySQL target; SQLite-compatible migrations for local dev/testing):

- **Server-First UI**: Laravel Blade layouts/components paired with **Livewire** and **Tailwind CSS v4** (compiled via Vite).
- **No Separate SPA / No Multi-Tenancy / No Microservices**: All back-office, store operations, and cashier register screens run within the unified Laravel application.
- **Transactional Integrity**: Business use cases run through single-responsibility Service/Action classes inside `DB::transaction()` with row locking (`lockForUpdate()`), idempotency keys, and immutable audit/ledger trails.

---

## 2. Bounded Contexts (Modular Monolith)

| Module / Context | Responsibility | Core Entities (Conceptual) |
| --- | --- | --- |
| **1. Staff, Roles & Store Access** | Staff authentication, Spatie RBAC roles/permissions, store-level employee access, active store context | `User`, `Role`, `Permission`, `Store`, `store_user` |
| **2. Stores, Registers & Settings** | Store profiles, billing registers per store, centralized business & store settings | `Store`, `Register`, `Setting` |
| **3. Shifts & Cash Drawer** | Mandatory shift open/close per register, cash paid-in/paid-out, reconciliation variances | `Shift`, `CashMovement` |
| **4. Catalog & Store Inventory** | Categories, products, SKUs/barcodes, minor-unit pricing, per-store stock levels, append-only stock ledger | `Category`, `Product`, `TaxRate`, `StoreStock`, `StockMovement` |
| **5. POS Checkout & Payments** | Register billing UI, tax-exclusive line totals, discounts, single/split tenders, idempotent checkout | `Order`, `OrderItem`, `Payment` |
| **6. Receipts, Voids & Audit** | Printable receipts, manager-approved voids/refunds with restock, immutable audit log, shift/sales reports | `AuditLog`, receipt views, report queries |

---

## 3. Conceptual Domain Model

```mermaid
erDiagram
    User }o--o{ Store : "assigned to"
    Store ||--o{ Register : "contains"
    Store ||--o{ StoreStock : "holds"
    Product ||--o{ StoreStock : "stocked in"
    Category ||--o{ Product : "groups"
    Product ||--o{ StockMovement : "tracks"
    Store ||--o{ StockMovement : "scopes"
    Register ||--o{ Shift : "hosts"
    User ||--o{ Shift : "opens and closes"
    Shift ||--o{ CashMovement : "records"
    Shift ||--o{ Order : "processes"
    Store ||--o{ Order : "belongs to"
    Order ||--|{ OrderItem : "contains"
    Order ||--o{ Payment : "settled by"
    User ||--o{ AuditLog : "performs"
```

> **Note**: Exact table schemas, indexes, and foreign keys are specified per feature inside `specs/NNN-slug/plan.md` after the corresponding `spec.md` is approved.

---

## 4. Laravel Application Structure

| Directory | Responsibility |
| --- | --- |
| `app/Enums/` | Backed PHP Enums (`TitleCase` keys) for statuses, movement types, payment methods, audit actions |
| `app/Models/` | Eloquent models with typed casts, relationships, and store/active query scopes |
| `app/Policies/` | Spatie permission + store-level access checks (`StorePolicy`, `RegisterPolicy`, `OrderPolicy`, etc.) |
| `app/Services/` or `app/Actions/` | Clean SOLID domain services/actions owning business rules, transactions, locking, and audit logging |
| `app/Support/` | Pure PHP calculators and helpers (integer minor-unit `Money`, `TaxCalculator`, rounding) |
| `app/Http/Controllers/` & `app/Http/Requests/` | Thin HTTP endpoints and Form Requests for non-Livewire routes/actions |
| `app/Livewire/` | Focused Livewire UI components delegating mutations to Services/Actions |
| `resources/views/` | Reusable Blade `<x-...>` components, layouts, and Livewire views styled with Tailwind CSS v4 |
| `tests/Feature/` | PHPUnit feature tests covering HTTP/Livewire flows, RBAC, store access isolation, transactions, and `AC-*` |
| `tests/Unit/` | Pure PHP unit tests for pricing, tax, discount, and rounding logic |

---

## 5. Specification Roadmap

1. **`001-core-auth-stores-registers`** — Staff authentication, Spatie roles & permissions, store management, billing registers, employee store assignments, active store context, and foundational audit logging.
2. **`002-business-settings`** — Centralized business & store settings (currency, tax rate defaults, receipt header/footer, operational toggles).
3. **`003-register-shifts`** — Shift open/close lifecycle, cash drawer movements, expected vs. counted cash variance, and manager overrides.
4. **`004-catalog-and-store-inventory`** — Categories, products, SKUs/barcodes, minor-unit pricing, per-store stock balances, and atomic stock ledger movements.
5. **`005-pos-checkout-and-payments`** — Livewire POS billing screen, mandatory open-shift guard, tax-exclusive calculation, strict negative-stock blocking, idempotent payment capture, and receipts.
6. **`006-voids-refunds-and-reporting`** — Manager-authorized voids/returns with inventory restocking, shift Z-reports, and multi-store sales summaries.
