# Project Structure Notes

The project is arranged by role because that is easy to present:

- `pages/` contains pages that visitors can open without logging in.
- `staff/` contains login, logout, dashboard, and stock update pages.
- `manager/` contains pages for station managers.
- `admin/` contains network-wide admin pages.
- `includes/` contains reusable PHP code used by many pages.
- `assets/` contains CSS and JavaScript.
- `ajax/` contains the small live-search endpoint.
- `database/` contains the SQL files needed for setup.
- `docs/` contains notes for presentation and study.

The code is intentionally plain PHP instead of a framework. That makes the flow easier to trace during a class presentation:

1. A page reads input from `GET` or `POST`.
2. The page validates the input.
3. Database work is done through PDO prepared statements.
4. The page redirects or renders HTML.
5. Shared layout comes from `header.php` and `footer.php`.
