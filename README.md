# NEXTWAVE Financial Management System — PHP + MySQL v1.0

## Included
- PHP 8.1+ / MySQL 8.0+ application package based on the modular v1.7 interface.
- Login/logout with PHP password hashing, session hardening and CSRF tokens.
- MySQL schema for users, company settings, branches, chart of accounts, vouchers, voucher lines, journal entries/lines, counterparties, checks, inventory, generic module records and audit logs.
- Voucher Management saves real voucher records to MySQL and loads the register from the database.
- Every other module has a persistent module-record form and record register, stored by module in `module_records`. The original module-specific forms and dashboards remain as interface prototypes unless stated above; they are not all yet mapped to their normalized accounting tables.
- Dashboard voucher/review/journal metrics query MySQL. Starter Chart of Accounts is seeded by the installer.

## Install on XAMPP / hosting
1. Copy the extracted `NEXTWAVE_FMS_PHP_MySQL_v1.0` folder into your web root (for XAMPP: `htdocs/nextwave-fms`).
2. Create an empty MySQL database named `nextwave_fms` in phpMyAdmin.
3. Edit `includes/config.php` and set DB_HOST, DB_NAME, DB_USER, DB_PASS. Set APP_BASE_URL to `/nextwave-fms` if installed in that folder.
4. Visit `http://localhost/next/install.php`. Create the first Administrator account.
5. After successful installation, DELETE `install.php` from the server.
6. Visit `http://localhost/next/login.php` and sign in.

## Important accounting controls before production
- This is a functional starter application, not yet a fully validated accounting/ERP deployment.
- Voucher approvals, posting, double-entry balancing, period locks, bank reconciliation, BIR forms/e-filing, payroll statutory computations, inventory valuation and financial statements need business-rule implementation and testing before live use.
- Never expose the installer publicly; use HTTPS, strong unique passwords, daily database backups, least-privilege MySQL credentials and role-based access review.
- Use a dedicated MySQL user instead of `root` on production hosting.
- Uploaded voucher supporting documents are not yet stored; the original file picker is retained as a visual prototype.

## Directory structure
- `index.php`, `modules/*.php` — dashboard and 28 modules
- `includes/` — database connection, session, security and helper functions
- `actions/` — server-side save handlers
- `database/schema.sql` — normalized MySQL starter schema
- `assets/` — original v1.7 CSS and JavaScript
