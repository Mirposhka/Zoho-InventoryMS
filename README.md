<div align="center">

<img src="public/assets/img/favicon.png" alt="Inventory MS logo" width="64" height="64" />

# Inventory Management System

**Full-stack Laravel inventory control system for tracking SKUs, purchases, outgoing dispatches, stock adjustments, and financial reports.**

![Status](https://img.shields.io/badge/status-v1-0f766e?style=flat-square)
![PHP](https://img.shields.io/badge/PHP-%5E8.3-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Database](https://img.shields.io/badge/Database-SQLite%20%7C%20MySQL%20%7C%20PostgreSQL-003B57?style=flat-square&logo=sqlite&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-slate?style=flat-square)

</div>

---

## Contents

- [Purpose](#purpose)
- [Goal](#goal)
- [What's in the app](#whats-in-the-app)
- [How it works](#how-it-works)
- [Requirements](#requirements)
- [Run the project](#run-the-project)
- [Connect Database & Auth](#connect-database--auth)
- [Contributing & Deploy](#contributing--deploy)
- [Scripts / Pipeline](#scripts--pipeline)
- [Repository layout](#repository-layout)
- [Brand](#brand)

---

## Purpose

Small inventory operations often lose stock accuracy when purchases, customer dispatches, and manual stock corrections happen across disconnected spreadsheets without locking, audit trails, or reorder thresholds. This application centralizes catalog management, stock-in/stock-out workflows, partner directories, and valuation reporting in a single web workspace.

### Who it's for

- **Small-scale business owners** who want a ready-to-use Inventory Management System without complex enterprise setup.
- **Warehouse & inventory staff** recording daily incoming purchases, outgoing dispatches, physical stock adjustments, and PDF invoices (`staff` role).
- **Operations administrators** managing product catalogs, reorder points, reporting, and user accounts (`admin` role).

### What makes it different

1. **Atomic stock accounting:** Purchases, dispatches, edits, reversals, and manual stock adjustments execute inside `DB::transaction()` with row-level `lockForUpdate()` and negative-stock guards.
2. **Immutable stock ledger:** Every quantity change logs `qty_before`, `qty_after`, delta, reason, and acting user in `stock_movements`, viewable per product on its Stock Card or system-wide.
3. **Zero-build static UI:** Runs on prebuilt AdminLTE 2 / Bootstrap 3 / jQuery / DataTables assets paired with `public/css/ims.css` and `public/js/ims-crud.js` — no Node build step required to run locally.

---

## Goal

- **Current stage:** Version 1 (`v1`)

| Goal | Target / Success Signal | Status |
| :--- | :--- | :--- |
| Zero stock drift across concurrent writes | All mutations atomic with `lockForUpdate()` + automated tests | Verified (`14 tests / 109 assertions`) |
| Complete movement traceability | 100% of stock changes recorded in `stock_movements` | Implemented |
| Ready-to-run small-business inventory workflow | Seeded demo data, PDF/Excel reports, and role-based access out of the box | Implemented |

---

## What's in the app

- **Dashboard (`/home`):** Total inventory valuation (`SUM(price * qty)`), reorder alerts, 30-day purchase spend vs. outgoing value, 14-day SVG stock-flow chart, category valuation bars, and 1-click **Restock** links.
- **Products & Stock Cards (`/products`, `/products/{id}`):** SKU management, units, per-product `reorder_level`, category & stock-status filters, safe image uploads (`jpeg`, `png`, `webp` up to 2 MB), PDF/Excel exports, and per-SKU Stock Card timelines.
- **Purchases (`/purchases`) & Outgoing (`/outgoing`):** Auto-numbered references (`PO-00001`, `SO-00001`), unit price & line-total snapshots, date-range filters, live stock updates, and per-order PDF invoices.
- **Stock Ledger & Adjustments (`/stock-movements`):** Filterable audit trail with manual `add`, `subtract`, and `set` physical-count adjustments plus PDF/Excel exports.
- **Directories (`/customers`, `/suppliers`, `/sales`):** Server-side DataTables CRUD, idempotent Excel imports (`CustomersImport`, `SuppliersImport`, `SalesImport`), and PDF/Excel exports.
- **Reports (`/reports`):** Date- and category-filtered financial summary, top-moving products, dead/slow stock detection, and category valuation PDF export.
- **Navigation, Security & Admin (`/user`, `Ctrl+K`):** Global `Ctrl+K` command palette (`/api/search`), `/` and `n` table shortcuts, rate-limited login (`5` attempts / 60s), self-service password change, and `admin`-only user management.

---

## How it works

Blade templates rendered by Laravel 13 controllers serve the UI, while resource tables fetch paginated JSON via `Yajra\DataTables` (`DataTables::eloquent`) and submit mutations over CSRF-protected AJAX handled by `public/js/ims-crud.js`. Controllers wrap stock-changing operations in database transactions, record ledger rows in `stock_movements`, and generate PDF/Excel exports on demand using `barryvdh/laravel-dompdf` and `maatwebsite/excel`.

```mermaid
flowchart LR
    Client["Browser (AdminLTE + DataTables + ims-crud.js)"]
    Routes["routes/web.php (auth & role middleware)"]
    Controllers["Laravel 13 Controllers"]
    DB[("SQLite / MySQL / PostgreSQL")]
    Exports["DomPDF & Maatwebsite Excel (PDF / XLSX)"]
    Storage["public/upload/products/"]

    Client -- "HTTP / AJAX + CSRF" --> Routes
    Routes --> Controllers
    Controllers -- "Transactions & lockForUpdate()" --> DB
    Controllers -- "Images" --> Storage
    Controllers -- "Reports & Invoices" --> Exports
    Exports -- "File download" --> Client
```

---

## Requirements

### Local runtime

| Dependency | Version | Purpose |
| :--- | :--- | :--- |
| PHP | `^8.3` (tested on `8.5.12`) | Application runtime (`ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer`, `pdo_sqlite`) |
| Composer | `2.x` | PHP dependency management |
| SQLite | Bundled (`pdo_sqlite`) | Default local database (`database/database.sqlite`) |

### Full-feature / production deploy

| Dependency | Requirement | Purpose |
| :--- | :--- | :--- |
| Database | MySQL, MariaDB, PostgreSQL, or SQLite | Production persistence (`config/database.php`) |
| PHP extensions | `ext-gd` / `ext-zip` / `ext-xml` | PDF image rendering (DomPDF) and `.xlsx` spreadsheet I/O (PhpSpreadsheet) |
| Mailer | SMTP credentials (`MAIL_MAILER=smtp`) | Password reset emails (`MAIL_MAILER=log` locally) |
| Asset toolchain *(optional)* | Node.js + Vite `^7.0.7` | Only needed if editing `resources/css/app.css` or `resources/js/app.js` |

### Main packages (`composer.lock`)

| Package | Installed Version | Role |
| :--- | :--- | :--- |
| `laravel/framework` | `v13.45.0` | Core MVC, Auth, Validation, Eloquent ORM |
| `barryvdh/laravel-dompdf` | `v3.1.2` | PDF reports and purchase/outgoing invoices |
| `maatwebsite/excel` | `4.0.7` | Excel `.xlsx` exports and directory imports |
| `yajra/laravel-datatables` | `v13.0.0` | Server-side DataTables JSON endpoints |
| `phpunit/phpunit` *(dev)* | `^12.5.12` | Automated feature & integrity test suite |

---

## Run the project

```bash
git clone https://github.com/Mirposhka/Zoho-InventoryMS.git
cd Zoho-InventoryMS
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open `http://127.0.0.1:8000` and sign in with the seeded accounts:

- **Admin:** `admin@mail.com` / `password123!`
- **Staff:** `staff@mail.com` / `password123!`

### CLI commands

| Command | Description |
| :--- | :--- |
| `composer run setup` | Installs PHP + JS deps, copies `.env`, generates `APP_KEY`, runs migrations, and builds Vite assets |
| `composer run dev` | Starts `php artisan serve`, queue listener, `pail` logs, and `vite` concurrently |
| `composer run test` | Clears config cache and runs the PHPUnit test suite |
| `php artisan migrate:fresh --seed` | Resets database and seeds admin/staff users plus demo inventory data |
| `php vendor/bin/phpunit --testdox` | Runs all 14 tests (109 assertions) using in-memory SQLite (`phpunit.xml`) |

### Environment variables

Defaults in `.env.example`:

| Variable | Default (`.env.example`) | Where to get / set it |
| :--- | :--- | :--- |
| `APP_NAME` | `IMSLaravel` | Display name in `config/app.php` |
| `APP_ENV` | `local` | Set to `production` when deploying |
| `APP_KEY` | *(empty)* | Generated via `php artisan key:generate` |
| `APP_DEBUG` | `true` | Set to `false` in production |
| `APP_URL` | `http://localhost` | Base URL of your local or self-hosted instance |
| `DB_CONNECTION` | `sqlite` | `sqlite`, `mysql`, `mariadb`, `pgsql`, or `sqlsrv` (`config/database.php`) |
| `DB_DATABASE` | *(uses `database/database.sqlite`)* | Database name or SQLite file path when using MySQL/PostgreSQL |
| `DB_HOST` / `DB_PORT` | *(unset for sqlite)* | Database host & port for non-SQLite connections |
| `DB_USERNAME` / `DB_PASSWORD` | *(unset for sqlite)* | Database credentials for non-SQLite connections |
| `SESSION_DRIVER` | `file` | Session backend (`file`, `database`, etc.) |
| `MAIL_MAILER` | `log` | Use `smtp` + host/credentials from your email provider for password resets |

---

## Connect Database & Auth

1. **SQLite (default local):** Ensure `database/database.sqlite` exists (`touch database/database.sqlite` on Unix or `New-Item database\database.sqlite` on Windows) and `DB_CONNECTION=sqlite` is set in `.env`.
2. **MySQL / PostgreSQL (production):** Set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
3. **Run migrations & seeders:**
   ```bash
   php artisan migrate --seed
   ```
   `DatabaseSeeder` creates `admin@mail.com` (`admin`) and `staff@mail.com` (`staff`) and calls `DemoDataSeeder` (skipped automatically if products or customers already exist).
4. **Role-based access control:** Registration (`/register`) and User Management (`/user`) are restricted to `role:admin` (`app/Http/Middleware/Role.php`). Change seeded passwords immediately in production via the header **Password** modal.

---

## Contributing & Deploy

```mermaid
flowchart LR
    Feature["feature/* branch"] -->|PR & PHPUnit pass| Dev["development"]
    Dev -->|Merge| Main["main"]
    Main -->|Manual deploy| Server["Local / Self-hosted PHP server"]
```

1. Branch off `development`: `git checkout -b feature/your-change`.
2. Make focused changes and verify views and syntax:
   ```bash
   php artisan view:cache
   php vendor/bin/phpunit --testdox
   ```
3. Commit and push to your branch, then open a Pull Request targeting `development`.
4. **Manual deploy checklist (no CI/CD configured):** Set `APP_ENV=production` and `APP_DEBUG=false`, run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`.

---

## Scripts / Pipeline

- **Seeders:** `Database\Seeders\DatabaseSeeder` calls `DemoDataSeeder` (`database/seeders/DemoDataSeeder.php`) to populate 4 categories, 4 suppliers, 6 customers, 3 sales reps, 8 products with images in `public/upload/products/`, 12 purchases, 15 outgoing orders, and 35 stock-movement ledger entries.

| Script / Command | Source | Purpose |
| :--- | :--- | :--- |
| `php artisan migrate --seed` | Laravel Artisan | Applies schema migrations (`2018_*` + `2026_12_08_*`) and runs `DatabaseSeeder` |
| `php artisan db:seed --class=DemoDataSeeder` | `database/seeders/DemoDataSeeder.php` | Idempotently inserts sample inventory data (skips if products/customers exist) |
| `composer run test` | `composer.json` | Clears config cache and runs PHPUnit (`phpunit.xml`) |

---

## Repository layout

```text
Zoho-InventoryMS/
├── app/
│   ├── Exports/                  # DomPDF/Excel export classes (Categories, Customers, Products, Purchases, Outgoing, Sales, StockMovements)
│   ├── Http/
│   │   ├── Controllers/          # Auth/, Category, Customer, Home, OutgoingProduct, Product, Purchase, Report, Sale, StockMovement, Supplier, User
│   │   └── Middleware/Role.php   # Role-based access gate (403 Forbidden on mismatch)
│   ├── Imports/                  # Validated Excel imports (CustomersImport, SalesImport, SuppliersImport)
│   └── *.php                     # Eloquent models (Category, Customer, OutgoingProduct, Product, Purchase, Sale, StockMovement, Supplier, User)
├── bootstrap/                    # Laravel application bootstrap & provider registration
├── config/                       # Framework, auth, database, mail, session configs
├── database/
│   ├── migrations/               # Base tables + 2026_12_08_* constraints, modern IMS features, English schema rename
│   └── seeders/                  # DatabaseSeeder.php & DemoDataSeeder.php
├── public/
│   ├── assets/                   # Prebuilt AdminLTE 2, Bootstrap 3, jQuery, DataTables, Font Awesome, SweetAlert2
│   ├── css/ims.css               # Design tokens, layout overrides, KPI grid, command palette, toasts
│   ├── js/ims-crud.js            # Shared DataTables CRUD, inline validation, Ctrl+K palette, toasts
│   └── upload/products/          # Product image uploads & demo product PNGs
├── resources/views/              # Blade templates (auth, categories, customers, errors, layouts, outgoing, products, purchases, reports, sales, stock_movements, suppliers, user)
├── routes/web.php                # All authenticated & auth web/JSON/export routes
└── tests/Feature/                # ExampleTest.php & InventoryIntegrityTest.php
```

---

## Brand

Design tokens live in `public/css/ims.css`:

| Token | Hex | Usage |
| :--- | :--- | :--- |
| `--ims-bg` | `#f8fafc` | Application canvas background |
| `--ims-surface` | `#ffffff` | Cards, modals, top bar |
| `--ims-surface-muted` | `#f1f5f9` | Table headers, hover/muted fills |
| `--ims-sidebar` | `#0f172a` | Navigation sidebar |
| `--ims-accent` | `#0f766e` | Primary buttons, active indicators, focus rings |
| `--ims-success` | `#15803d` | Healthy stock & purchase badges |
| `--ims-warning` | `#b45309` | Low-stock & outgoing badges |
| `--ims-danger` | `#dc2626` | Out-of-stock badges & destructive actions |

- **Image assets:** `public/assets/img/favicon.png`, `public/assets/img/apple-icon.png`, `public/user-profile.png`, `public/upload/products/demo-*.png`

---

<div align="center">
  <sub>Inventory Management System &middot; Built with Laravel 13</sub>
</div>
