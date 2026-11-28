# CAFE!N Website and Point of Sale

A responsive cafe website and role-protected point-of-sale system built with CodeIgniter 4, PHP 8.2, and MySQL/MariaDB.

## Project preview

Open [PREVIEW.html](PREVIEW.html) for an offline preview of the public landing page, or [MENU_PREVIEW.html](MENU_PREVIEW.html) for the complete cafe menu. The running application provides staff sign-in at `/login` and the POS at `/pos`.

## Local setup

Requirements: PHP 8.2+, Composer, MySQL 8 or MariaDB 10.4+, and the PHP extensions `intl`, `mbstring`, `mysqli`, `gd`, and `fileinfo`.

```bash
composer install
cp .env.example .env
php checks/preflight.php
php spark cafein:install
php spark serve --host 127.0.0.1 --port 8080
```

Before running the installer, create an empty `cafein_redesign` database and update the database values in `.env`. On Windows Command Prompt, use `copy .env.example .env` instead of `cp`. The interactive installer creates the schema, seeds all 71 menu variants, and securely creates the first administrator account.

Open <http://localhost:8080/> after startup. Detailed XAMPP, Apache, manual SQL, upload, and first-login instructions are in [START_HERE.md](START_HERE.md).

## Production deployment

Point the web server document root to `public/`, install dependencies with `composer install --no-dev --optimize-autoloader`, set `CI_ENVIRONMENT = production`, configure the production `app.baseURL` and database credentials through environment variables, run `php spark migrate --all`, and ensure `writable/` plus `public/uploads/` are writable. Never deploy `.env`; it is excluded by `.gitignore`.

The offline HTML files are previews only. A production host must support PHP 8.2 and MySQL/MariaDB for authentication, inventory, customer management, and sales to work.

The project includes the full original cafe video, self-hosted fonts, the supplied menu image and 71 menu variants. No stock photography, generated cafe photos, invented reviews or hardcoded account passwords are included.

## Requirements mapping

| Requirement | Implementation |
| --- | --- |
| Four-table database and relationships | `database/schema.sql`, CI migration in `app/Database/Migrations` |
| Product CRUD / archive and image preparation | `Manage`, `UploadService`, `/admin/products` |
| Customer CRUD | `Manage`, `/pos/customers` |
| Staff CRUD, avatar preparation, hashed passwords | `Manage`, `UploadService`, `/admin/staff` |
| Authentication and protected management pages | `Auth`, `AuthService`, `StaffAuth`, route filters |
| Record sale, optional customer, stock validation | `SaleService`, `/pos/record-sale` |
| Sales history and required joined information | `Pos`, `/pos/sales`, required foreign keys plus historical snapshots |

See [VALIDATION.md](VALIDATION.md) for checks and runtime limits. Cafe media attribution and source status are in `public/assets/media/SOURCES.md`.

## Verification

```bash
php vendor/bin/phpunit --filter "PosFlowTest|FieldsTest|HealthTest"
node checks/client_check.cjs
```

Run `php checks/preflight.php` before installing or deploying. The test suite covers authorization, price calculation, stock transactions, overselling protection, replay protection, and historical sale records.
