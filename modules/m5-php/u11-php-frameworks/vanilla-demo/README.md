# Plain PHP vs Laravel: the same page twice

Two versions of the same ProductDB page (list, three to a page, add with validation, delete), working on the **same `products` table**. Add a product in one and it shows up in the other.

| | Plain PHP | Laravel |
|---|---|---|
| Where | `vanilla-demo/index.php` (one file) | `productdb/` |
| Address | <http://localhost:8001/index.php> | <http://localhost:8000/products> |
| Start | `cd vanilla-demo && php -S localhost:8001` | `cd productdb && php artisan serve` |

## Setup (once)

From the repository root, with the database running (`docker compose up -d --wait db`):

```sh
echo "CREATE DATABASE IF NOT EXISTS productDB;" | scripts/sql.sh
cd modules/m5-php/u11-php-frameworks
composer create-project laravel/laravel:^13.0 productdb
cp -R ../../../solutions/modules/m5-php/u11-php-frameworks/checkpoints/06-self-study/productdb/. productdb/
```

Then in `productdb/.env` set `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1` (`db` in the dev container), `DB_DATABASE=productDB`, `DB_USERNAME=root`, `DB_PASSWORD=root` and `SESSION_DRIVER=file`, and run `php artisan migrate --seed --seeder=ProductSeeder`.

The plain PHP page reads `DB_HOST` from the environment, so in the dev container start it with `DB_HOST=db php -S 0.0.0.0:8001`.

## What to show, side by side

| Job | Plain PHP (`index.php`) | Laravel |
|---|---|---|
| Connect to the database | `new PDO("mysql:host=...", user, pass, [...])`, credentials in the code | Lines in `.env`; nothing to write |
| Create the table | Hand-written SQL, run by hand | `Schema::create(...)` in a migration; `php artisan migrate` |
| Route a URL to code | `if ($_SERVER['REQUEST_METHOD'] === 'POST')` and a `?page=` check | `Route::resource('products', ProductController::class)` (7 routes in one line) |
| Validate | About 25 lines of `if`/`elseif` and `filter_var`, plus a `SELECT COUNT(*)` for uniqueness | `'code' => 'required\|string\|max:50\|unique:products,code'` |
| Show errors and refill the form | Build `$errors` and `$old` arrays yourself | `@error('code')` and `old('code')` |
| Insert | `INSERT ... VALUES (?, ?, ?, ?, ?, NOW(), NOW())` | `Product::create($request->validated())` (timestamps are automatic) |
| Pagination | Count, `ceil`, clamp the page, `LIMIT`/`OFFSET`, build the links | `Product::latest()->paginate(3)` and `{{ $products->links() }}` |
| Protect forms (CSRF) | Make a token, store it, compare it with `hash_equals` on every POST | `@csrf`; checked for you |
| Escape output | Call `htmlspecialchars` through your own `e()` on every value | `{{ $value }}` escapes by default |
| One-time message | Session key, read, then `unset` | `->withSuccess('...')` |
| Reuse a layout | Copy the page head, or write your own `include` | `@extends('products.layouts')` |
| Add edit, search and tests | Rewrite more of everything above | `make:request`, a `where()` and `php artisan test` |

Try these in both and watch what happens:

1. Add a product with an empty code, a quantity of `0` and a price of `abc`.
2. Add a code that exists already (`SF-i14`).
3. Name a product `<b>Test</b>` and check it is shown as text.
4. Delete a product, then reload: is the green message shown only once?
5. Open the page source of each form and find the hidden token.

## Fairness note

The plain PHP version is not written badly: it uses prepared statements, escapes output, checks a CSRF token and validates. That is the point. Everything Laravel does here, you *can* do by hand, and you must then write, test and maintain all of it, for every page. This page has only list, add and delete. Editing, search, login and an API would each add the same kind of code again.
