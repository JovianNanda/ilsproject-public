# Project Status — Ilsproject Inventory Management System

**Last Updated:** 2026-12-20  
**Current Phase:** Proposal Alignment, Bilingual Polish & Design Overhaul (**All Core & Proposal Features Complete**)

---

## Completed Features

- [x] **Phase 1 — Foundation & Initial Seeded Catalog:**
  - Laravel 13 (`laravel/framework` v13.48.0) on PHP 8.5.12, preserving `PROPOSAL TA_ARINDA_R3.pdf`.
  - MySQL configuration (`ilsproject_inventory` on `127.0.0.1:3306`, timezone `Asia/Makassar`).
  - Normalized 16-table schema (8 core + 8 operational/audit tables).
  - Eloquent models, `UserRole` enum, non-negative `Inventory` saving guard, and idempotent seeders (2 stores, 3 users, 3 categories, 21 models, 10 colors, 7 sizes, 385 variants, 770 zero-quantity inventories).
  - Authentication, active-user check, `role` middleware, Policies, Gates, and Overview Dashboard.
- [x] **Phase 2 — User Management, Product & Variant Catalog, and Stock Overview:**
  - **User Management (`/users`, Owner-only):** Search/store/status filtering, employee account creation (`role = employee` enforced server-side), edit, store assignment, and activation/deactivation with self-deactivation prevention.
  - **Product & Variant Catalog (`/products` & `/catalog-attributes`, Employee-only):** Product model CRUD & active toggle, extensible Category/Color/Size attribute management, batch Color × Size variant generator with automatic SKU generation and zero-stock `inventories` initialization across active stores, plus safe variant removal guarded against positive stock or movement references.
  - **Stock Overview (`/stock-overview`, Owner & Employee):** Multi-filter inventory matrix (store, category, model, color, size, stock state, keyword search), summary metrics, stock status badges, and inline minimum-stock threshold updates (Employee-only).
- [x] **Phase 3 — Stock Receiving & Inter-Store Stock Distribution:**
  - **Laravel Boost (`laravel/boost` v2.11.2):** Installed as dev dependency with Laravel 13 guidelines generated in `CLAUDE.md`.
  - **Stock Receiving (`/stock-receiving`, Employee-only):** Multi-row inbound supplier batches inside `DB::transaction()` with row locking, sequential `RCV-YYYYMMDD-0001` references, target-store inventory increment, and immutable `receiving` audit entries in `stock_movements`.
  - **Stock Distribution (`/stock-distribution`, Employee-only):** Inter-store transfers (`Toko Barito` ↔ `Toko Kerobokan`) with live source-store availability hints, atomic source stock deduction (`in_transit`, `distribution_out`), receipt confirmation supporting partial arrivals (`received`, `distribution_in`), double-confirm protection, and in-transit cancellation restoring source stock (`cancelled`, `distribution_cancel`).
  - **Dashboard Live Movements:** Overview Dashboard renders recent `stock_movements` with a `Live Audit` badge and `"View History"` link once operational records exist while preserving the empty state when none are recorded.
- [x] **Phase 4 — Stock Opname & Stock Adjustment:**
  - **Stock Opname (`/stock-opname`, Employee-only):** Draft-then-finalize physical count sessions (`OPN-YYYYMMDD-0001`) with live system quantity and variance preview, discrepancy review, cancellation of draft sessions, atomic finalization reconciling inventory only for non-zero differences, double-finalize protection, and `opname` entries in `stock_movements`.
  - **Stock Adjustment (`/stock-adjustment`, Employee-only):** Manual positive/negative corrections (`ADJ-YYYYMMDD-0001`) with required reason, live projected stock preview, non-negative enforcement preventing reductions below zero, and immutable `adjustment` entries in `stock_movements`.
- [x] **Phase 5 — Monitoring, Audit History & PDF Reports:**
  - **PDF Engine:** Installed `barryvdh/laravel-dompdf` (`v3.1.2` / `dompdf/dompdf` `v3.1.6`) with offline print-ready Blade PDF templates (no external CDN/font dependencies).
  - **Restock Priority (`/restock-priority`, Owner & Employee):** Classifies active monitored rows (`minimum_stock > 0` and `quantity <= minimum_stock`) into `Critical` (0 pairs), `High` (≤ 50% of Min), and `Medium` (51%–100% of Min) ordered by urgency and deficit, with filters, PDF export, and live dashboard preview.
  - **Stock History (`/stock-history`, Owner & Employee):** Chronological `stock_movements` audit ledger with inflow/outflow/net-change summary KPIs, multi-field filters (store, type, user, date range, SKU/notes search), and role-aware reference links (clickable for Employees, read-only codes for Owners).
  - **Stock Reports & PDF (`/reports`, `/reports/pdf`, Owner & Employee):** Interactive report builder and print-ready A4 PDF downloads for `Stock Summary` (portrait), `Stock Movements` (landscape), and `Restock Priority` (portrait), capped at 1,000 rows per PDF.
  - **Placeholder Cleanup:** Removed `ModulePlaceholderController` and `dashboard/coming-soon.blade.php` — all 51 application routes are live with zero placeholder routes remaining.
- [x] **Polish & Release Enhancements:**
  - **CSV / Excel-Compatible Exports (`/reports/csv`, Owner & Employee):** UTF-8 BOM CSV downloads for `Stock Summary`, `Stock Movements`, and `Restock Priority`, linked from Reports, Restock Priority, and Stock History.
  - **Printable Stock Opname PDFs (Employee-only):** Blank physical count sheet (`/stock-opname/count-sheet`) and per-session discrepancy report (`/stock-opname/{stockOpname}/pdf`) with signature blocks.
  - **Bilingual `EN` / `ID` UI Switcher (`POST /locale` + `SetLocale` middleware):** Session-persisted English and Bahasa Indonesia translations (`lang/en/ui.php`, `lang/id/ui.php`) defaulting to English.
  - **Store-Scoped Employee Access (Option B):** Branch-assigned employees (`store_id != null`) are locked to stock operations inside their own store (including two-step distribution handshake: source dispatches/cancels, destination confirms receipt) while keeping read-only cross-store visibility. Employees with `store_id = null` act as **multi-store supervisors** able to operate both branches.
  - **Live MySQL HTTP Smoke Walkthrough:** Verified all Owner & Employee pages, PDF/CSV exports, RBAC `403` boundaries, and `EN`/`ID` switching against live local MySQL (`ilsproject_inventory`).
- [x] **Proposal Alignment & Design Overhaul (2026-12-20):**
  - **Restock Priority `0 / 1 / 2` Traffic-Light Novelty:** Aligned `RestockPriorityService` with `PROPOSAL TA_ARINDA_R3.pdf` (`0` = High Priority / Red, `1` = Medium Priority / Yellow, `2` or `<= minimum_stock` = Low Priority / Green) using SQLite+MySQL-portable `CASE WHEN` ordering, plus a direct `Download PDF` button inside the Dashboard Restock Priority card.
  - **Guarded Delete for Products & Users:** Added `DELETE /products/{product}` (blocked if positive stock or historical transaction references exist) and `DELETE /users/{user}` (blocked for self, Owner accounts, or users with audit history references), each with confirmation prompts.
  - **Distribution Discrepancy (`Selisih`) & Receiving Shortcut:** Added live and final discrepancy calculation column on `stock-distribution/show` and a one-click `Distribute Stock` prefill action (`?from_receiving=`) from `stock-receiving/show`.
  - **Real Bali Store Addresses:** Updated `StoreSeeder` to `Jl. Tukad Barito Barat No. 22, Denpasar` and `Jl. Raya Canggu No. 123, Kerobokan`.
  - **Expanded Bilingual `EN` / `ID` Coverage:** Translated dashboard, filters, table headers, priority tiers, badges, reports, PDF templates, confirmations, and error messages in `lang/en/ui.php` and `lang/id/ui.php`.
  - **Taste-Skill UI, Dashboard & Responsiveness Overhaul:** Created `public/favicon.svg`, added skip-link and immediate keyboard focus rings, built an editorial split login screen, redesigned the Overview Dashboard into an asymmetric decision-driven layout (command banner + 3-tier restock triage strip, KPI cards, branch comparison meters, category share bars, Restock Priority queue with PDF, Recent Movements, and 1-click branch pill switcher), and refined responsive breakpoints down to `320px`.
- [x] **Automated Test Suite:** `php artisan test` passes **79/79 tests (602 assertions)** on SQLite `:memory:`.
- [x] **Code Formatting:** `vendor\bin\pint --format agent` passes with no style issues.
- [x] **Documentation:** `README.md`, `ARCHITECTURE.md`, and `PROJECT_STATUS.md` updated.
- [x] **Version Control:** Git repository initialized on `main` with clean baseline commit.

---

## Environment Notes

1. **Local MySQL Database Is Live & Seeded:**
   - All 19 migrations (Batch 1) have run against local MySQL (`ilsproject_inventory` on `127.0.0.1:3306`).
   - Seeded baseline confirmed: `2` stores, `3` users, `3` categories, `21` product models, `10` colors, `7` sizes, `385` variants, `770` inventory records (`0` total quantity, `0` movements).
   - Full read-only HTTP smoke walkthrough passed across Owner and Employee accounts.

---

## Release Status

All 5 planned core phases plus CSV exports, printable Stock Opname count sheet PDFs, bilingual `EN`/`ID` UI switching, live MySQL smoke verification, and Git baseline initialization are complete.
