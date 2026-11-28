# Validation

## Completed in this build environment

- The complete CodeIgniter/PHP suite passes: 17 tests and 44 assertions covering sale calculations, stock updates, replay protection, authorization, account revocation, validation, and historical records. The only PHPUnit notice is that no optional code-coverage driver is installed.
- Both database migrations were applied to a fresh MariaDB 10.4 database. The resulting `sales` table includes the receipt and add-on fields, foreign keys, unique request key, and receipt index; the temporary validation database was removed afterward.
- The development server returned HTTP 200 for both `/` and `/login`; the rendered page titles and response bodies were verified.
- Both JavaScript files pass Node syntax checks.
- The actual public-menu script was executed with a DOM contract: landing/full-menu categories switch, exact official Matcha Latte prices render as ₱120 / ₱145, Plain Croffle as ₱85, and the full Croffles category renders ten items.
- The actual sale script was executed with a DOM contract: ₱130.10 × 3 gives ₱390.30; overselling, fractional quantities, out-of-stock products and an empty selection disable submission; correcting quantity clears the validation error.
- All 71 printed-menu variants have unique name/variant combinations, with representative source prices checked. The exact supplied menu image is included for visual comparison.
- Both offline previews are exported from the real public PHP view. Their local asset links resolve, IDs are unique, each page has one h1, and every image has an alt attribute.
- The shipped SQL schema and seed were translated only for MySQL declaration syntax and loaded into SQLite for a smoke check: 71 products, zero initial stock, all three required foreign keys, negative-stock rejection, customer deletion retaining the sale, and referenced-product deletion restriction.
- Every management POST form includes a CSRF field; all management routes are inside staff/admin authorization groups.
- The included film is the complete 29.488-second 1080 × 1920 source video, with both video and audio streams. The layout keeps its 9:16 aspect ratio.
- The package excludes the original .env credentials, session files and logs.

## Additional checks before production deployment

Actual browser screenshots, visual comparison at responsive breakpoints, keyboard navigation, uploads, printing, and complete video playback still require manual acceptance testing. Responsive layouts, focus states, and reduced-motion rules are implemented; inspect them on the production host after deployment.

Run `php checks/preflight.php` and the verification commands in README.md on the production runtime before launch. Use a separate test database for automated tests.

## Browser acceptance check

1. Open the public page at widths 1440, 1024, 768, 390 and 320; confirm there is no horizontal page overflow.
2. Play the cafe film from the beginning through the matcha preparation; test controls and fullscreen.
3. Switch each menu category and open the full/printed menu.
4. Sign in as admin; upload a product picture and avatar; create/edit/archive/restore products and create/edit/delete a customer and an unused staff account.
5. Give a product stock 5. Record quantity 2: total should be twice its database price and stock should become 3. Request 4: no sale should be added and stock should stay 3. Quantity 3 should succeed and stock should become 0.
6. Record a walk-in and a customer sale; verify all required history columns and printable detail.
7. Sign in as staff and verify admin product/staff routes return 403. Sign out and verify protected routes redirect to login.
8. Confirm current business hours and any additional Google review text before publishing them.
