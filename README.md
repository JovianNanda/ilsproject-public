# Sistem Informasi Pengelolaan Stok pada UMKM Ilsproject Berbasis Web

A centralized, web-based Inventory Management System built with **Laravel** and **MySQL** for **UMKM Ilsproject**, a sandal business operating two physical stores:

1. **Toko Barito** (`BRT`)
2. **Toko Kerobokan** (`KRB`)

> **Scope Note:** This application is strictly an internal inventory management system. It does **not** implement sales transactions, shopping carts, online payments, payment gateways, customer management, or e-commerce features.

---

## Technology Stack

- **Backend:** PHP 8.5 (`^8.3`), Laravel 13 (`laravel/framework` v13.48.0), `barryvdh/laravel-dompdf` (PDF report & count sheet export), UTF-8 CSV exports, bilingual `EN` / `ID` UI switcher
- **Database:** MySQL (`ilsproject_inventory`)
- **Frontend:** Laravel Blade, HTML, plain CSS (`public/css/app.css`), vanilla JavaScript (`public/js/app.js`)
- **Local Environment:** XAMPP / Laragon, Composer, PHPUnit 12 (SQLite `:memory:` for isolated automated tests)

> No Node.js build step is required at runtime to serve the administrative interface locally on XAMPP or `php artisan serve`.

---

## Installation & Environment Configuration

1. **Install PHP dependencies** (if cloning fresh):
   ```sh
   composer install
   ```

2. **Configure environment file**:
   Copy `.env.example` to `.env` if `.env` does not exist yet:
   ```sh
   copy .env.example .env
   php artisan key:generate
   ```

3. **Verify MySQL configuration in `.env`**:
   ```ini
   APP_NAME="Ilsproject Inventory"
   APP_TIMEZONE=Asia/Makassar

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ilsproject_inventory
   DB_USERNAME=root
   DB_PASSWORD=
   ```

---

## Database Setup & Seeders

1. **Start MySQL** from your **XAMPP Control Panel** (or Laragon).
2. **Create the MySQL database** (`ilsproject_inventory`) using phpMyAdmin or the MySQL CLI:
   ```sql
   CREATE DATABASE IF NOT EXISTS ilsproject_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. **Run migrations and seeders**:
   ```sh
   php artisan migrate --seed
   ```
   Or to reset and re-seed from scratch:
   ```sh
   php artisan migrate:fresh --seed
   ```

### Seeded Catalog & Accounts Summary

- **Stores (2):** `Toko Barito` (`BRT`), `Toko Kerobokan` (`KRB`)
- **Categories (3):** `Sandal Flat`, `Sandal 2cm`, `Heels`
- **Product Models (21):**
  - *Sandal Flat (8):* Oliv, Donna, Harvey, Issa, Zoya, Lora, Jolly, Hira
  - *Sandal 2cm (6):* Becca, Filla, Milla, Hely, Anna, Giya
  - *Heels (7):* Gisel, Medy, Ery, Xiera, Luna, Rossa, Feya
- **Colors (10):** Coffee, Cream, Black, White, Silver, Sweet Nude, Stone, Caramel, Wine, Bronze
- **Sizes (7):** `36`, `37`, `38`, `39`, `40`, `41`, `42`
- **Product Variants (385):** All valid Product × Color × Size combinations (no duplicate or invalid color combinations)
- **Initial Inventories (770):** `385` variants × `2` stores initialized with `quantity = 0`

### Default Seeded Login Credentials

All seeded accounts use the default password `password`:

| Role | Name | Email | Assigned Store |
|---|---|---|---|
| Owner (`owner`) | Pemilik Ilsproject | `owner@ilsproject.local` | All Stores |
| Employee (`employee`) | Karyawan Toko Barito | `barito@ilsproject.local` | Toko Barito |
| Employee (`employee`) | Karyawan Toko Kerobokan | `kerobokan@ilsproject.local` | Toko Kerobokan |

---

## How to Run Locally

Start the Laravel development server:

```sh
php artisan serve
```

Then open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser.

Alternatively, point an Apache VirtualHost in XAMPP to the `public/` directory.

---

## Running Automated Tests

Automated tests run against an isolated in-memory SQLite database configured in `phpunit.xml`:

```sh
php artisan test
```
