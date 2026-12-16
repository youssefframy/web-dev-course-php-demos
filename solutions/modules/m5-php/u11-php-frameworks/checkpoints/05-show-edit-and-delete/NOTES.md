# Notes: Unit 11 checkpoint 05

Cumulative: this is the complete CRUD app. It adds the four remaining controller methods, the final `UpdateProductRequest`, the `show` and `edit` views, and the Action column in `index`.

Differences from the slides:

- **Laravel 13, not 10.** The slides use Laravel 10 and PHP 8.2. These answers use the current Laravel 13 (`composer create-project laravel/laravel:^13.0`), which needs PHP 8.3 or newer, the same as the dev container. Differences students may notice: a new project uses SQLite until `.env` is changed; the session driver defaults to `database` (the course changes it to `file` so no sessions table is needed); there is no `app/Http/Kernel.php` (middleware is set in `bootstrap/app.php`); there is no `routes/api.php`; and `route:list` shows 8 routes, not 13, because Laravel 10's extra Ignition and Sanctum routes are gone.
- **The unique rule on update.** The slides describe `unique:products,code,`.$this->product->id` as setting a "default value". It does not: the third part of `unique` is an id to **ignore**, so a product may keep its own code but not take another's. The answer's comment says this, and the README explains it.
- **`validated()`, the stricter rules and the stable order** from checkpoint 04 apply here as well.
- **`update()` redirects back** to the edit form, as the slides do. After a failed validation the form shows what was typed (through `old()`), not the saved values, which is why the end-to-end check for a rejected update looks at the *show* page to prove nothing was saved.
- **Delete** uses a `DELETE` form with a `confirm()`, as the slides do. A product on the last page that is the only one there leaves the visitor on the list's first page, because `destroy()` redirects to `products.index`.
- **Tested.** An end-to-end script (39 checks) covered the welcome page, an empty list, a missing CSRF token (419), invalid and valid adds, the flash shown once, duplicate codes, a posted `id` being ignored, pagination and numbering, show, edit prefill, update with the same code and another product's code, delete, and 404s. `storage/logs/laravel.log` stayed empty. It was run on PHP 8.6 locally and the test suite also on `php:8.3-cli`, which is the dev container's version.
