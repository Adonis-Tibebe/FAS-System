# Course Concepts Implemented

This checklist is based on the uploaded web course PDF. The project covers the main practical topics without using a heavy framework.

## HTML

- Semantic page structure with `header`, `nav`, `main`, `section`, `article`, `form`, and `table`.
- Forms for searching stations, logging in, reporting issues, updating stock, and managing admin records.
- Accessible labels, button text, and table headings.

## CSS and CSS3

- Shared variables for colors, spacing, radius, shadows, and transitions.
- Responsive grid layouts for station cards, dashboards, tables, and forms.
- Hover, focus, animation, and status pill styles.
- Mobile navigation and flexible cards that wrap cleanly on small screens.

## JavaScript and DOM

- Mobile navigation toggle.
- Password show/hide button.
- Client-side form checks for required fields and minimum password length.
- Character counter for report descriptions.
- Table filtering on admin/manager screens.

## AJAX

- `ajax/search_count.php` returns a live station count while the public search filters change.
- JavaScript uses `fetch()` and updates the page without a full reload.

## PHP

- Page routing using plain PHP files.
- Reusable helper files for authentication, database access, CSRF, validation, and audit logging.
- Server-side form handling with redirects and flash messages.
- File upload handling for station photos.

## Sessions and Cookies

- Sessions store the logged-in user, role, station, flash messages, and CSRF token.
- Session timeout is read from the database settings table.
- Secure cookie settings use `httponly` and `samesite`.
- The homepage stores a simple last-search cookie as a course concept example.

## MySQL and SQL

- Normalized tables for roles, users, stations, fuel types, fuel status, history, reports, login logs, audit logs, settings, and password reset tokens.
- `JOIN`, `LEFT JOIN`, `GROUP BY`, `COUNT`, `SUM`, `CASE`, and aggregate reports.
- Prepared statements are used for user input.
- `install.sql` creates and seeds the full database in one import.

## Security and Validation

- Passwords use `password_hash()` and `password_verify()`.
- CSRF tokens protect state-changing forms.
- Output is escaped with the shared `e()` helper.
- Role checks protect Staff, Manager, and Admin pages.
- Login failures and administrative actions are logged.
- Same-IP cooldown reduces repeated public reports.

## HTTP and Error Handling

- Redirects after successful form submissions.
- Custom 403 and 404 pages.
- CSV export headers for admin reports.
- JSON response headers for the AJAX endpoint.

## Concepts Not Added

- XML was not added because JSON is cleaner for the AJAX endpoint.
- Bootstrap was not used because the project already has custom CSS.
- Real-time WebSockets were not added because they would make the project less undergrad-friendly.
