# Notes: Unit 11 checkpoint 03

`productdb/` holds only the files that this checkpoint creates or edits. Lay it over a fresh `laravel/laravel:^13.0` project. It contains `Product` (with `$fillable`), the migration, `routes/web.php`, and the **generated, still empty** `ProductController`, `StoreProductRequest` and `UpdateProductRequest` that `make:model -mcr --requests` writes.

Differences from the slides:

- **Laravel 13, not 10.** The slides use Laravel 10 and PHP 8.2. These answers use the current Laravel 13 (`composer create-project laravel/laravel:^13.0`), which needs PHP 8.3 or newer, the same as the dev container. Differences students may notice: a new project uses SQLite until `.env` is changed; the session driver defaults to `database` (the course changes it to `file` so no sessions table is needed); there is no `app/Http/Kernel.php` (middleware is set in `bootstrap/app.php`); there is no `routes/api.php`; and `route:list` shows 8 routes, not 13, because Laravel 10's extra Ignition and Sanctum routes are gone.
- **The migration's file name** has the date and time of the day the student ran the command, so no two students have the same one. The answer uses a fixed name, `2026_12_16_000000_create_products_table.php`. If a student copies it over a project that already has their own migration, they get two `create_products_table` migrations and `migrate` fails with "table already exists"; delete one.
- **`migrate:rollback`** with no option undoes the whole last batch. The first `migrate` in a new project runs the default migrations and `products` in one batch, so the README uses `--step=1`.
- **`code` is unique** in the database as well as in validation. The column is `VARCHAR(255)`; the form request limits it to 50.
- **The generated request stubs return `false` from `authorize()`.** Left unchanged, every form answers 403. The next checkpoint changes it.
- **The routes** are `Route::resource('products', ProductController::class)`, as in the slides. The slides' route list has 13 lines (Laravel 10); this one has 8 with `--except-vendor`.
