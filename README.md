# Fuel Availability System (FAS)

FAS is a plain PHP/MySQL web app for checking fuel availability at stations before traveling there. 

## Features

- Public station search by text, fuel type, and availability status
- Station detail page with current stock and 7-day status history
- Visitor accuracy reports with a same-IP cooldown
- Staff dashboard and bulk fuel-stock update for one assigned station
- Manager dashboard, own-station report resolution, and staff account management
- Admin dashboards and CRUD pages for users, stations, fuel types, settings, reports, and logs
- Three admin reports with CSV export: network status, report activity, and login summary

## Tech Stack

- HTML5, CSS3, vanilla JavaScript
- PHP 8+ with PDO
- MySQL/MariaDB with InnoDB tables
- XAMPP local deployment

## XAMPP Installation

1. Copy the `fas-system` folder into your XAMPP `htdocs` directory.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Easiest option: use the top-level **Import** tab and import `database/install.sql`.
5. Alternative option: create/select a database named `fas_db`, then import `database/schema.sql`, then import `database/seed.sql`.
6. Edit `config/config.php` if your MySQL username or password is different.
7. Visit `http://localhost/fas-system/pages/index.php`.

If phpMyAdmin says `#1046 No database selected`, click `fas_db` in the left sidebar first and then import again. That error means phpMyAdmin is executing table statements without an active database selected.

For a better local setup, create a limited database user instead of using `root`:

```sql
CREATE USER 'fas_app'@'localhost' IDENTIFIED BY 'choose_a_local_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON fas_db.* TO 'fas_app'@'localhost';
FLUSH PRIVILEGES;
```

Then update `DB_USER` and `DB_PASS` in `config/config.php`.

## Demo Accounts

All seeded accounts use this password:

```text
Demo@1234
```

| Role | Email |
|---|---|
| Admin | `admin@fas.local` |
| Manager | `manager.bole@fas.local` |
| Staff | `staff.bole@fas.local` |

## Folder Structure

```text
fas-system/
  admin/          Admin pages
  ajax/           Small AJAX endpoint used by the homepage
  assets/         CSS and JavaScript
  config/         Database configuration
  database/       schema.sql and seed.sql
  docs/           Student notes and course concept checklist
  includes/       Shared PHP helpers
  manager/        Manager pages
  pages/          Public pages
  staff/          Staff login, logout, dashboard, update
  uploads/        Station photo uploads
```

## Roles

- Visitor: searches stations and submits reports
- Staff: updates fuel stock for their assigned station
- Manager: staff permissions plus own-station staff and report management
- Admin: full network access

## Student Notes

The `docs/` folder explains the folder layout and maps the project to the course topics from the uploaded PDF. This keeps the website itself clean while still giving presenters enough detail to explain the project.

## Security Notes

- All SQL uses PDO prepared statements.
- Passwords are created with `password_hash()` and checked with `password_verify()`.
- State-changing forms use CSRF tokens.
- Dynamic output is escaped with the shared `e()` helper.
- Station photo uploads check extension, real MIME type, size, and randomized filenames.
- Accounts are deactivated with `is_active = 0`; they are not hard-deleted.

## Manual Testing Checklist

- Correct and incorrect login for each role
- Account lockout after repeated failed logins
- CSRF rejection by removing the hidden token from a form
- Staff cannot update another station by changing submitted IDs
- Visitor report cooldown for the same station and IP
- XSS input renders as harmless text
- SQL injection strings are treated as search text
- Fake image uploads are rejected
- Mobile layout at 375px width
