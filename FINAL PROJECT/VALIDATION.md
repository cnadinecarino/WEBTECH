# Validation

## Completed in this build environment

- Both JavaScript files pass Node syntax checks.
- The actual public-menu script was executed with a DOM contract: landing/full-menu categories switch, exact official Matcha Latte prices render as ₱120 / ₱145, Plain Croffle as ₱85, and the full Croffles category renders ten items.
- The actual sale script was executed with a DOM contract: ₱130.10 × 3 gives ₱390.30; overselling, fractional quantities, out-of-stock products and an empty selection disable submission; correcting quantity clears the validation error.
- All 71 printed-menu variants have unique name/variant combinations, with representative source prices checked. The exact supplied menu image is included for visual comparison.
- Both offline previews are exported from the real public PHP view. Their local asset links resolve, IDs are unique, each page has one h1, and every image has an alt attribute.
- The shipped SQL schema and seed were translated only for MySQL declaration syntax and loaded into SQLite for a smoke check: 71 products, zero initial stock, all three required foreign keys, negative-stock rejection, customer deletion retaining the sale, and referenced-product deletion restriction.
- Every management POST form includes a CSRF field; all management routes are inside staff/admin authorization groups.
- The included film is the complete 29.488-second 1080 × 1920 source video, with both video and audio streams. The layout keeps its 9:16 aspect ratio.
- The package excludes the original .env credentials, session files and logs.

## Checks requiring your PHP environment

This execution environment does not contain a working PHP or MySQL/MariaDB runtime. Installing a local test runtime was blocked by its network restrictions. Therefore PHP syntax, CodeIgniter requests, PHP uploads, password/session behavior and MySQL transactions have not been executed here.

A working browser runtime was also unavailable, so actual browser screenshots, visual comparison at responsive breakpoints, keyboard navigation, and video playback have not been verified here. Responsive layouts, focus states and reduced-motion rules are implemented; inspect them in your browser after setup.

The SQL/DOM checks above do not establish that the PHP/MySQL integration passes.

Run `php checks/preflight.php`, the PHP lint command in START_HERE.md, and `php vendor/bin/phpunit --filter "PosFlowTest|FieldsTest"` after setup. The included PHPUnit tests cover server-calculated prices, stock deduction, overselling rollback, exact-stock sales, replay protection, nullable-customer deletion, anonymous route protection, admin permissions, revoked accounts, exact money calculations and invalid numeric input.

## Browser acceptance check

1. Open the public page at widths 1440, 1024, 768, 390 and 320; confirm there is no horizontal page overflow.
2. Play the cafe film from the beginning through the matcha preparation; test controls and fullscreen.
3. Switch each menu category and open the full/printed menu.
4. Sign in as admin; upload a product picture and avatar; create/edit/archive/restore products and create/edit/delete a customer and an unused staff account.
5. Give a product stock 5. Record quantity 2: total should be twice its database price and stock should become 3. Request 4: no sale should be added and stock should stay 3. Quantity 3 should succeed and stock should become 0.
6. Record a walk-in and a customer sale; verify all required history columns and printable detail.
7. Sign in as staff and verify admin product/staff routes return 403. Sign out and verify protected routes redirect to login.
8. Confirm current business hours and any additional Google review text before publishing them.
