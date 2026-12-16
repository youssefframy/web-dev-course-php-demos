# Notes: Unit 11 checkpoint 04

Cumulative: this folder holds everything from checkpoint 03, plus `AppServiceProvider` (Bootstrap 5 paginator), the layout, the index and create views, and `ProductController` with `index`, `create` and `store` written. `show`, `edit`, `update` and `destroy` are still the empty generated methods, and `UpdateProductRequest` is still the generated stub.

Differences from the slides:

- **Laravel 13, not 10.** The slides use Laravel 10 and PHP 8.2. These answers use the current Laravel 13 (`composer create-project laravel/laravel:^13.0`), which needs PHP 8.3 or newer, the same as the dev container. Differences students may notice: a new project uses SQLite until `.env` is changed; the session driver defaults to `database` (the course changes it to `file` so no sessions table is needed); there is no `app/Http/Kernel.php` (middleware is set in `bootstrap/app.php`); there is no `routes/api.php`; and `route:list` shows 8 routes, not 13, because Laravel 10's extra Ignition and Sanctum routes are gone.
- **`validated()` instead of `all()`.** The slides save `$request->all()`, which would pass on any extra field the browser sent. The answer saves `$request->validated()`. `$fillable` would also stop `id`, so this is a second line of defence.
- **A stricter `price` rule.** The slides only say `required`. The answer uses `required|numeric|min:0|max:999999.99`, because the column is `DECIMAL(8,2)`: text such as "abc" or a huge number would otherwise reach the database and give a 500 error page. `quantity` is `integer|min:1|max:10000`, and `code` has `max:50`.
- **Stable order.** The slides use `Product::latest()->paginate(3)`. `latest()` sorts by `created_at` only, which has one-second resolution, so products saved in the same second have no fixed order and can land on two pages or none. The answer adds `->orderByDesc('id')` (found by an end-to-end test that added products quickly).
- **Numbering** uses `$products->firstItem() + $loop->index`, so page 2 continues from 4. The slides' `++$i` restarts at 1 on every page.
- **Missing `<tr>`.** The slides' `@empty` cell sits directly in `<tbody>`; the answer wraps it in a row, with `colspan` equal to the number of columns.
- **The flash alert is in the layout** and not copied into each view, so it shows after create, update and delete alike.
- **Typos.** The slides write `@yeild` (should be `@yield`) and, in the route table, `DELETE /product/{product}` (the route is `/products/{product}`).
- **CDN files** are Bootstrap 5.3.1 and Bootstrap Icons 1.10.5 as in the slides. Bootstrap's own files carry `integrity` hashes (checked against the files at jsdelivr). The icon stylesheet has none, because it loads font files from its own folder.
- **Not seen in a browser.** Everything was tested with HTTP requests (39 checks) but not rendered in a graphical browser, so the look of the pages and the CDN integrity check were not seen with eyes.
