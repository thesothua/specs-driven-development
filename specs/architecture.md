# POS Domain Architecture & Specification Roadmap

- **Status**: `Draft Baseline`
- **Governed By**: [constitution.md](./constitution.md)

---

## 1. Architectural Style

This application is a **monolithic Laravel 13 POS web application**:

- **Server-First UI**: Blade templates styled with Tailwind CSS v4 (`resources/css/app.css`, Vite) handle layout, catalog management, shifts, receipts, and back-office screens.
- **Interactive Register Ergonomics**: The POS terminal screen uses lightweight form submissions / fetch endpoints (plus optional Alpine.js if needed for instant keypad, barcode focus, or cart state) while keeping pricing, tax, totals, and stock validation authoritative on the server.
- **Database Integrity**: All business state lives in relational tables with foreign keys, constraints, and transactional Laravel Actions.

---

## 2. Bounded Contexts (POS Modules)

| Context | Responsibility | Core Entities (Conceptual) |
| --- | --- | --- |
| **1. Staff & Access** | Authentication, role permissions, manager override authorization | `User`, `Role` (Enum) |
| **2. Registers & Shifts** | Terminal registers, shift open/close, cash movements, reconciliation | `Register`, `Shift`, `CashMovement` |
| **3. Catalog & Pricing** | Categories, products, SKUs/barcodes, minor-unit pricing, tax classes | `Category`, `Product`, `TaxRate` |
| **4. Inventory Ledger** | Stock on hand and immutable stock movement history | `StockMovement`, stock balance |
| **5. Checkout & Orders** | Active cart/parked orders, line snapshots, discounts, tenders, completions/voids | `Order`, `OrderItem`, `Payment` |
| **6. Receipts & Reports** | Receipt rendering, shift Z-report, daily sales totals | Receipt views, query services |

---

## 3. Conceptual Domain Model

```mermaid
erDiagram
    User ||--o{ Shift : "opens and closes"
    Register ||--o{ Shift : "hosts"
    Shift ||--o{ CashMovement : "records"
    Shift ||--o{ Order : "processes"
    Category ||--o{ Product : "groups"
    Product ||--o{ StockMovement : "tracks"
    Product ||--o{ OrderItem : "referenced by"
    Order ||--|{ OrderItem : "contains"
    Order ||--o{ Payment : "settled by"
```

> **Note**: Exact table schemas, columns, and foreign keys are designed per feature inside `specs/NNN-slug/plan.md` after the corresponding `spec.md` is approved.

---

## 4. Laravel Code Organization Conventions

| Directory | Responsibility |
| --- | --- |
| `app/Enums/` | Backed PHP Enums (`TitleCase` keys) for roles, order statuses, payment methods, stock movement reasons |
| `app/Models/` | Eloquent models with typed casts, relationships, and scopes |
| `app/Policies/` | Role and ownership checks for POS operations and overrides |
| `app/Http/Requests/` | Validation and request-level authorization |
| `app/Http/Controllers/` | Thin HTTP controllers delegating to Actions and returning Blade views or redirects/JSON |
| `app/Actions/` | Single-purpose transactional domain actions (e.g. `OpenShift`, `CompleteOrder`, `AdjustStock`) |
| `app/Support/` | Pure PHP domain calculators (minor-unit `Money`, `TaxCalculator`, `OrderTotals`) |
| `resources/views/` | Blade layouts, reusable `<x-...>` components, and module views |
| `tests/Feature/` | HTTP, authorization, database transaction, and `AC-*` end-to-end Laravel tests |
| `tests/Unit/` | Fast pure-logic tests for pricing, tax, rounding, and discount math |

---

## 5. Recommended Specification Roadmap

Each milestone below becomes its own `specs/NNN-slug/` folder using [spec-template.md](./_templates/spec-template.md):

1. **`001-staff-roles-and-shifts`** — Staff authentication, Cashier vs Manager roles, registers, and shift open/close cash reconciliation.
2. **`002-catalog-and-inventory`** — Categories, products, SKU/barcode lookup, minor-unit prices, and atomic stock ledger adjustments.
3. **`003-pos-checkout-and-payments`** — Register screen, cart/line items, discounts/taxes, cash/card/split payments, change calculation, and transactional sale completion.
4. **`004-receipts-voids-and-refunds`** — Printable receipts, parked/held orders, manager-approved voids/returns with inventory restocking.
5. **`005-shift-and-sales-reporting`** — Shift Z-reports, daily revenue/tax summaries, and payment method breakdowns.
