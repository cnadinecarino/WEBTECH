# CAFE!N — website and POS

Open **PREVIEW.html** first for the redesigned landing page. It includes the real cafe video, the menu, the cafe gallery, and the visit section. **MENU_PREVIEW.html** shows the full menu with working category buttons. Keep these files beside the `public` folder. These two offline previews show the public website; the actual admin and POS require PHP and a database.

## Run with XAMPP on Windows

1. Use PHP **8.2 or newer** and MySQL 8 or MariaDB 10.4+. Start MySQL in XAMPP. The original project's Composer dependencies are included in `vendor`.
2. Enable PHP extensions `intl`, `mbstring`, `mysqli`, `gd` and `fileinfo` in `php.ini`. For tests, also enable `sqlite3`. Restart Apache after changing PHP settings. If your terminal cannot find PHP, use `C:\xampp\php\php.exe` in place of `php` below.
3. Extract this project to a folder such as `C:\xampp\htdocs\cafein`. Open a terminal in that folder.
4. Create a fresh empty database in phpMyAdmin named **cafein_redesign**, using `utf8mb4_unicode_ci`.
5. Copy `env` to `.env` (`copy env .env` in Command Prompt). Set your local database username and password there. The supplied example uses local XAMPP defaults: `root`, empty password, port 3306. No staff account password is preconfigured.
6. Run:

   ```text
   php checks/preflight.php
   php spark cafein:install
   ```

   Choose an admin username and full name when asked. The installer creates the tables, seeds the supplied menu, and prints a randomly generated initial password. Save that password.

7. Start the application:

   ```text
   php spark serve --host 127.0.0.1 --port 8080
   ```

8. Open **http://localhost:8080/**. Select **Admin / staff** in the navigation or open **http://localhost:8080/login**. Sign in using the installer output.
9. In **Staff accounts**, edit your administrator account and set your own password. In **Products & stock**, enter the actual stock quantities. All 71 menu variants begin at **zero stock**, so the application does not invent inventory.

For Apache rather than the development server, point the web root at this project's `public` directory, enable `mod_rewrite`, and set `app.baseURL` in `.env` to the exact public URL. For a standard htdocs installation this may be `http://localhost/cafein/public/`.

PHP uploads: use `upload_max_filesize = 6M` or higher and `post_max_size = 8M` or higher. Product and avatar uploads are limited by the application to 5 MB. PHP needs write access to `writable` and `public/uploads`.

## Open the POS

The admin/staff sign-in is in the public header and footer. Both roles can view the dashboard, record sales, view sales history, and create, read, edit and delete customer records. Only administrators can manage products, inventory and staff accounts.

- **Products & stock:** add and edit a product, price, size, stock and image. Archive/restore products to retain historical sales.
- **Customers:** full CRUD, with required name/email and optional phone. Sales can also be recorded as walk-ins.
- **Staff accounts:** full CRUD, role selection, avatar upload, password changes and deactivation. Staff linked to recorded sales must be deactivated instead of deleted. You cannot delete your signed-in account or remove the last active admin.
- **Record a sale:** select a product, optionally select a customer, enter a whole quantity, and record. The server computes the price and updates stock inside a database transaction. Overselling is rejected. Repeated submission of the same form returns the original sale without deducting stock twice.
- **Sales history:** product/variant, customer or walk-in, staff, quantity, total, local date/time and a printable sale detail. Historical names and prices are retained even when catalog details change.

## Database files

The required `products`, `customers`, `users`, and `sales` tables and their foreign keys are retained. Added fields support menu variants, categories, account roles, archival, image paths, sale snapshots and duplicate-submit protection. Product and user IDs are unsigned consistently with their foreign keys.

The recommended installer uses `app/Database/Migrations` and `app/Database/Seeds/MenuSeeder.php`.

For a manual SQL installation **instead**, import `database/schema.sql` and then `database/menu_seed.sql` into a fresh database, configure `.env`, and run `php spark cafein:admin` to create the first administrator. Do not run the migration installer after manually importing the same tables. A database initialized through SQL should continue to use the SQL installation path.

## Official menu and cafe content

`app/Data/menu.json` is transcribed from the supplied printed menu. Signature coffees have separate 12 oz and 16 oz rows; classic/non-coffee/refreshers use hot/iced variants as printed. Croffles are individual products, including classics and premium flavors. Customs are listed on the full menu; the admin can create stock-tracked add-on products if needed. `public/assets/media/official-menu.png` preserves the supplied source for comparison. After setup, the public menu uses active products and prices from the database.

The full 29.488-second portrait video is included with its original audio. Its frame maintains 9:16, using a neutral matte and native accessible playback controls; it does not crop the barista or the matcha preparation. Playback begins only when the visitor chooses it.

Facebook blocked access during the build, so the photo gallery uses authentic stills from the supplied cafe video. The reviews section before Find Us links to the exact Google knowledge listing supplied in chat. The build environment could not retrieve actual Google review text, so no quotations, ratings, or reviewer identities were invented. To publish verified quotes, add objects with `author`, `text`, and the original HTTPS `source` link to `app/Data/reviews.json`; the quote layout is already implemented. More detail is in `public/assets/media/SOURCES.md`.

Cafe address, phone, Facebook, Maps and review links are in `app/Config/Cafe.php`. Hours are omitted because the supplied project and public listing disagree; fill `hours` only after checking with the cafe.

## Checks

See **VALIDATION.md** for checks completed and runtime limits. Run the PHP suite in your PHP environment:

```text
php vendor/bin/phpunit --filter 'PosFlowTest|FieldsTest'
```

On Windows Command Prompt use double quotes around the filter: `php vendor/bin/phpunit --filter "PosFlowTest|FieldsTest"`.

Run syntax checks in PowerShell:

```powershell
Get-ChildItem app,tests -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Node is needed only for the optional JavaScript checks, not to run the site:

```text
node checks/client_check.cjs
```

The offline previews are generated from the same public PHP view. After editing that view, `python checks/build_preview.py` regenerates them (Python 3; the exporter itself uses only the standard library).
