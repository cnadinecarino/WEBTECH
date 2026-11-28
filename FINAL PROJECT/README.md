# CAFE!N Website and POS

CAFE!N is a CodeIgniter 4 cafe website with a protected staff point-of-sale system. It provides a public landing page and menu, inventory and product management, customer and staff management, secure authentication, sale recording, printable receipts, and sales history.

## Technology

- PHP 8.2+
- CodeIgniter 4.7
- MySQL 8 or MariaDB 10.4+
- HTML, CSS, and JavaScript
- Composer

## Main features

- Responsive public cafe website and database-backed menu
- Administrator and staff authentication with hashed passwords
- Role-protected routes for administrator-only operations
- Product CRUD, inventory tracking, image processing, and archiving
- Customer and staff account management
- Transactional sale recording with stock validation
- Printable receipts and joined sales history
- CSRF protection, private response headers, and duplicate-sale protection

## Project structure

```text
app/                 Application code, configuration, views, and migrations
checks/              Preflight and project verification scripts
database/            Manual SQL schema and menu seed
public/              Web root, frontend assets, media, and uploads
tests/               PHPUnit unit, database, session, and feature tests
writable/            Runtime cache, logs, sessions, and temporary uploads
.env.example         Safe environment configuration template
START_HERE.md        Detailed local setup and usage guide
VALIDATION.md        Validation commands and known environment limits
```

## Local installation

### Requirements

Enable the PHP extensions `intl`, `mbstring`, `mysqli`, `gd`, and `fileinfo`. SQLite is also required for the automated database tests.

### Setup

1. Clone the repository and open the final-project directory:

   ```bash
   git clone https://github.com/cnadinecarino/WEBTECH.git
   cd "WEBTECH/FINAL PROJECT"
   ```

2. Install PHP dependencies:

   ```bash
   composer install
   ```

3. Copy the environment template:

   ```text
   Windows: copy .env.example .env
   macOS/Linux: cp .env.example .env
   ```

4. Create an empty MySQL database named `cafein_redesign` with `utf8mb4_unicode_ci` collation.

5. Update the database values and `app.baseURL` in `.env`. Never commit this file.

6. Verify the environment and install the application:

   ```bash
   php checks/preflight.php
   php spark cafein:install
   ```

   The installer creates the tables, seeds the 71 menu variants, and generates the initial administrator password. Save the generated password.

7. Start the development server:

   ```bash
   php spark serve --host 127.0.0.1 --port 8080
   ```

8. Open `http://localhost:8080/`. Staff sign-in is available at `/login`, and the POS begins at `/pos`.

All products intentionally start with zero stock. An administrator must enter the real inventory before recording sales.

## Manual database installation

If the Spark installer cannot be used, import these files into a fresh database in order:

1. `database/schema.sql`
2. `database/menu_seed.sql`

Then run `php spark cafein:admin` to create the first administrator. Do not run the migration installer after manually importing the same schema.

## Testing and validation

Run the primary PHP test suite:

```bash
php vendor/bin/phpunit --filter "PosFlowTest|FieldsTest|HealthTest"
```

Run the project checks:

```bash
php checks/preflight.php
python checks/verify_project.py
node checks/client_check.cjs
```

Node and Python are used only by the optional verification scripts, not by the running website.

## Deployment

Point the web server document root to `public/` whenever the hosting provider supports it. On shared hosting where that is not possible, keep the included root and public `.htaccess` files and configure the root rewrite for the chosen directory layout.

For production:

- Set `CI_ENVIRONMENT = production`.
- Set `app.baseURL` to the exact HTTPS URL with a trailing slash.
- Use the hosting provider's exact database hostname, name, username, and password.
- Ensure `writable/`, `public/uploads/products/`, and `public/uploads/avatars/` are writable.
- Keep `.env`, logs, sessions, and credentials out of version control.

InfinityFree has a 10 MB per-file hosting limit. The included cafe video is slightly larger than that limit and must be compressed below 10 MB or hosted by a dedicated video provider before deployment there.

## Documentation

- [Detailed setup and operation guide](START_HERE.md)
- [Validation report and commands](VALIDATION.md)
- [Media attribution and source notes](public/assets/media/SOURCES.md)
- [Offline landing-page preview](PREVIEW.html)
- [Offline menu preview](MENU_PREVIEW.html)

## Security

The repository contains no production `.env` file or hardcoded account password. Create administrator credentials during installation, change the initial password after signing in, and never commit hosting or database credentials.

## License

The CodeIgniter application framework is distributed under the MIT License. See [LICENSE](LICENSE) for details. Cafe branding and supplied media remain subject to their respective ownership and source terms.
