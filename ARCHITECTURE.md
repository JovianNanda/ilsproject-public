# Architecture Overview — Ilsproject Inventory Management System

## 1. Architectural Style

The application follows conventional **Laravel MVC** layered with lightweight **Form Requests**, **Middleware**, **Policies/Gates**, and **Service classes** so business logic stays organized, testable, and easy to explain in an academic *Tugas Akhir* setting:

```text
app/
├── Enums/
│   ├── StockAdjustmentStatus.php           # Draft and completed adjustment states
│   ├── StockDistributionStatus.php         # Draft, in_transit, received, cancelled states
│   ├── StockMovementType.php               # Receiving, distribution, opname, adjustment types
│   ├── StockOpnameStatus.php               # Draft, completed, cancelled opname states
│   ├── StockReceivingStatus.php            # Draft and completed receiving states
│   └── UserRole.php                        # Owner ('owner') and Employee ('employee') roles
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   │   └── AuthenticatedSessionController.php
│   │   ├── CatalogAttributeController.php  # Categories, colors, sizes management
│   │   ├── DashboardController.php         # Thin controller delegating to Dashboard & Restock services
│   │   ├── LocaleController.php            # EN / ID session locale switcher
│   │   ├── ProductController.php           # Product model CRUD
│   │   ├── ProductVariantController.php    # Batch variant generation, toggle, safe delete
│   │   ├── ReportController.php            # Report preview, Dompdf PDF & UTF-8 CSV export
│   │   ├── RestockPriorityController.php   # Urgency-ranked replenishment queue
│   │   ├── StockAdjustmentController.php   # Manual stock corrections with required reasons
│   │   ├── StockDistributionController.php # Inter-store transfers, confirm receipt, cancel
│   │   ├── StockHistoryController.php      # Chronological stock movement audit ledger
│   │   ├── StockOpnameController.php       # Draft counts, reconciliation, count-sheet & session PDFs
│   │   ├── StockOverviewController.php     # Store stock matrix + minimum stock updates
│   │   ├── StockReceivingController.php    # Inbound supplier receiving batches
│   │   └── UserController.php              # Owner-only employee account management
│   ├── Middleware/
│   │   ├── EnsureUserHasRole.php           # Route middleware alias: role:owner,employee
│   │   ├── EnsureUserIsActive.php          # Route middleware alias: active
│   │   └── SetLocale.php                   # Web middleware enforcing session EN / ID locale
│   └── Requests/
│       ├── Auth/LoginRequest.php           # Validation + rate limiting + active account check
│       ├── DashboardFilterRequest.php      # Validated store, category, and search filters
│       ├── Inventory/                      # Overview, receiving, distribution, opname, adjustment requests
│       ├── Monitoring/                     # Restock priority, stock history, and report requests
│       ├── Products/                       # Product, variant, category, color, size requests
│       └── Users/                          # StoreUserRequest, UpdateUserRequest
├── Models/
│   ├── Color.php
│   ├── Inventory.php                       # Includes non-negative stock saving guard
│   ├── Product.php
│   ├── ProductCategory.php
│   ├── ProductVariant.php
│   ├── Size.php
│   ├── StockAdjustment.php
│   ├── StockDistribution.php
│   ├── StockDistributionItem.php
│   ├── StockMovement.php                   # With type badge/label and reference link helpers
│   ├── StockOpname.php
│   ├── StockOpnameItem.php
│   ├── StockReceiving.php
│   ├── StockReceivingItem.php
│   ├── Store.php
│   └── User.php
├── Policies/
│   ├── InventoryPolicy.php
│   ├── ProductPolicy.php
│   └── UserPolicy.php
├── Providers/
│   └── AppServiceProvider.php              # Gates, policy bindings, clean pagination view
└── Services/
    ├── DashboardService.php                # Centralized read-only dashboard metrics & filters
    ├── ProductCatalogService.php           # Catalog CRUD, variant generation, safe deletion
    ├── ReportService.php                   # Shared preview & PDF report payload builder
    ├── RestockPriorityService.php          # Urgency tiering & deficit calculation
    ├── StockAdjustmentService.php          # Transactional manual correction & non-negative guard
    ├── StockDistributionService.php        # Transactional transfer, confirm, and cancel logic
    ├── StockHistoryService.php             # Filterable movement ledger & inflow/outflow stats
    ├── StockOpnameService.php              # Draft count capture, finalize reconciliation, cancel
    ├── StockOverviewService.php            # Multi-filter stock matrix & threshold updates
    ├── StockReceivingService.php           # Transactional inbound batch & movement logging
    └── UserManagementService.php           # Employee account management & status toggles
```

---

## 2. Main Modules & Authorization Matrix

| Module | Route | Owner (`owner`) | Employee (`employee`) | Current Status |
|---|---|---|---|---|
| Authentication | `/login`, `/logout` | Yes | Yes | Implemented |
| Overview Dashboard | `/dashboard` | Yes | Yes | Implemented |
| Products & Variants | `/products` (`DELETE /products/{product}`), `/catalog-attributes` | Forbidden (403) | Yes | Implemented (Phase 2 + Safe Delete) |
| Stock Overview | `/stock-overview` | Yes (View) | Yes (View + Min Stock) | Implemented (Phase 2) |
| Stock Receiving | `/stock-receiving` | Forbidden (403) | Yes | Implemented (Phase 3 + Distribute Shortcut) |
| Stock Distribution | `/stock-distribution` | Forbidden (403) | Yes | Implemented (Phase 3 + Discrepancy Column) |
| Stock Opname | `/stock-opname`, `/stock-opname/count-sheet`, `/stock-opname/{stockOpname}/pdf` | Forbidden (403) | Yes | Implemented (Phase 4 + PDF) |
| Stock Adjustment | `/stock-adjustment` | Forbidden (403) | Yes | Implemented (Phase 4) |
| Restock Priority | `/restock-priority` | Yes | Yes | Implemented (0/1/2 Traffic-Light Tiers) |
| Stock History | `/stock-history` | Yes | Yes | Implemented (Phase 5) |
| Stock Reports & Exports | `/reports`, `/reports/pdf`, `/reports/csv` | Yes | Yes | Implemented (Phase 5 + CSV) |
| User Management | `/users` (`DELETE /users/{user}`) | Yes | Forbidden (403) | Implemented (Phase 2 + Safe Delete) |

Authorization is enforced in **three layers**:
1. **Backend route middleware (`auth`, `active`, `role:...`) and Laravel Gates/Policies** (`UserPolicy`, `ProductPolicy`, `InventoryPolicy`).
2. **Store-scoped employee operational access (Option B):** Employees assigned to a single `store_id` (e.g., `Toko Barito` or `Toko Kerobokan`) can view all branches read-only and manage the shared catalog, but can only perform stock writes within their own store (including dispatching from / cancelling their own store, and confirming receipt of distributions arriving at their store). Employees with `store_id = null` act as **multi-store supervisors** and can operate both branches.
3. **UI visibility (`@can` and `canOperateStore()`)** in `resources/views/layouts/partials/sidebar.blade.php` and operational forms/tables.

---

## 3. Database Entity Overview (16 Application Tables)

### Core Active Tables (Seeded & Queried)
1. **`stores`**: Physical retail locations (`Toko Barito`, `Toko Kerobokan`).
2. **`users`**: Staff and owner accounts with `role`, nullable `store_id` (`nullOnDelete`), and `is_active`.
3. **`product_categories`**: Top-level categories (`Sandal Flat`, `Sandal 2cm`, `Heels`).
4. **`products`**: Sandal models belonging to a `product_category_id` (`unique(['product_category_id', 'name'])`, unique `code`).
5. **`colors`**: Normalized color master (`name`, `code`, `hex_code`).
6. **`sizes`**: Normalized size master (`36`–`42`, `sort_order`).
7. **`product_variants`**: Unique combination of `(product_id, color_id, size_id)` with unique `sku` (`{PRODUCT}-{COLOR}-{SIZE}`).
8. **`inventories`**: Store-specific stock quantities per variant, enforced by `unique(['product_variant_id', 'store_id'])`.

### Operational & Audit Tables (Active)
9. **`stock_receivings`** & 10. **`stock_receiving_items`**: Inbound stock deliveries per store.
11. **`stock_distributions`** & 12. **`stock_distribution_items`**: Inter-store transfers (source store → destination store) with sender/receiver confirmation fields.
13. **`stock_opnames`** & 14. **`stock_opname_items`**: Physical count sessions comparing `system_quantity` vs `physical_quantity`.
15. **`stock_adjustments`**: Documented manual corrections with `quantity_before`, `quantity_change`, `quantity_after`, and `reason`.
16. **`stock_movements`**: Centralized audit ledger (`store_id`, `product_variant_id`, `user_id`, `movement_type`, before/change/after quantities, polymorphic `reference_type`/`reference_id`, `occurred_at`).

*(Plus Laravel's standard `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, and `failed_jobs` framework tables.)*

---

## 4. Key Relationships

- `ProductCategory` `hasMany` `Product` and `hasManyThrough` `ProductVariant`
- `Product` `belongsTo` `ProductCategory`, `hasMany` `ProductVariant`
- `ProductVariant` `belongsTo` `Product`, `Color`, `Size`; `hasMany` `Inventory`, `StockMovement`
- `Store` `hasMany` `User`, `Inventory`, `StockMovement`
- `Inventory` `belongsTo` `ProductVariant`, `Store`
- `User` `belongsTo` `Store`
- `StockMovement` `belongsTo` `Store`, `ProductVariant`, `User`; `morphTo` `reference`

---

## 5. Important Technical Decisions

1. **Normalized Catalog Without Comma-Separated Attributes:** Colors and sizes live in `colors` and `sizes` tables and link strictly through `product_variants` so only valid business combinations exist.
2. **Database-Level Uniqueness & Non-Negative Stock Guard:** Composite unique indexes on `product_variants(product_id, color_id, size_id)` and `inventories(product_variant_id, store_id)` prevent duplicate variants/stock rows; `unsignedInteger` columns plus an Eloquent `saving` hook on `Inventory` prevent negative stock quantities.
3. **Portable Schema Builder Types:** Migrations use standard `string`, `foreignId`, `unsignedInteger`, and `timestamp` columns (rather than MySQL-specific `ENUM` DDL) so migrations behave consistently on MySQL 8 / MariaDB (XAMPP) and SQLite (`:memory:` tests).
4. **Zero Build-Step Frontend for XAMPP:** Administrative views use pure Blade templates with static `public/css/app.css`, `public/js/app.js`, and `public/favicon.svg` so no Vite dev server or Node build step is needed to run the app locally.
5. **Proposal-Aligned Restock Priority & Taste-Skill Design System:** `RestockPriorityService` implements the thesis proposal's `0 / 1 / 2` traffic-light tiers (`0` High/Red, `1` Medium/Yellow, `2` Low/Green) plus custom `minimum_stock` thresholds, using ANSI SQL `CASE WHEN` expressions portable across MySQL 8 and SQLite `:memory:`. The UI applies a calm warm-paper palette, single leather accent, asymmetric decision-driven dashboard, split editorial login view, keyboard skip-link and focus rings, and responsive breakpoints from `1440px` down to `320px`.
