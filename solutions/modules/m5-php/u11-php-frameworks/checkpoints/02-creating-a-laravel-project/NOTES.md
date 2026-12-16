# Notes: Unit 11 checkpoint 02

There is no answer folder: the project is whatever `composer create-project` produces, plus the `.env` edits, and `.env` is never committed. After this checkpoint `php artisan about` should show `Database .. mysql` and `Session .. file`.

Differences from the slides:

- **Laravel 13, not 10.** The slides use Laravel 10 and PHP 8.2. These answers use the current Laravel 13 (`composer create-project laravel/laravel:^13.0`), which needs PHP 8.3 or newer, the same as the dev container. Differences students may notice: a new project uses SQLite until `.env` is changed; the session driver defaults to `database` (the course changes it to `file` so no sessions table is needed); there is no `app/Http/Kernel.php` (middleware is set in `bootstrap/app.php`); there is no `routes/api.php`; and `route:list` shows 8 routes, not 13, because Laravel 10's extra Ignition and Sanctum routes are gone.
- **No Docker for the project.** The slides run the app with Docker Compose (`mariadb` as the host). The course uses `php artisan serve`, because the dev container already has PHP and MariaDB. The database host is `db` in the dev container and `127.0.0.1` on a student's own computer.
- **The database** is `productDB` as in the slides, with the password `root` of the course's practice database. The student creates it with `scripts/sql.sh` first, because `migrate`'s offer to create a missing database cannot be answered in every terminal.
- **create-project already ran migrations** against a SQLite file. Nothing needs to be done about them.
- **A 500 error naming `sessions`** means `SESSION_DRIVER` is still `database`. The README covers it.
