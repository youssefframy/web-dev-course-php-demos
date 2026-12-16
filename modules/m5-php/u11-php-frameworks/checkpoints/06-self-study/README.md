# Checkpoint 06: Self-study

## Goal

Extend ProductDB on your own: sample data from a seeder and a factory, a search box, a home page that goes to the list, and automated tests. The reference answer is in `solutions/`; try each part before you look.

## Concepts

- **A seeder** is a class that fills tables with starting data, run with `php artisan db:seed`. Unlike a migration it has no "ran already" record, so running it twice would insert twice. `updateOrCreate(['code' => ...], [...])` looks for a row with that code first and updates it if there is one, so the seeder can be run again safely.
- **A factory** describes one *random but believable* row. `Product::factory()->count(20)->create()` makes twenty. Factories use the `fake()` helper (names, sentences, numbers) and are most useful in tests and for filling a list long enough to need pages. A model needs the `HasFactory` trait before `Product::factory()` exists.
- **Query string.** `/products?q=deck` carries a search term in the address, so the result can be bookmarked and shared. A search form uses `method="get"` for the same reason. `$request->query('q')` reads it.
- **Grouping conditions.** `where('code', 'like', ...)->orWhere('name', 'like', ...)` reads as "code matches OR name matches". Written bare, that OR can swallow other conditions added later. Putting both inside one `where(function ($query) { ... })` puts brackets round them in the SQL.
- **`withQueryString()`** makes the page links keep the search term. Without it, "page 2" of a search would show page 2 of *all* products.
- **Feature tests.** A test sends a fake request to your app and checks the response and the database, in a second. `RefreshDatabase` rebuilds the tables before each test, in an in-memory SQLite database set in `phpunit.xml`, so tests never touch `productDB`. Once the tests pass, you can change the code and see at once whether anything broke.

## Before you start

You need checkpoint 05's finished app. If you skipped it:

```sh
cd modules/m5-php/u11-php-frameworks
composer create-project laravel/laravel:^13.0 productdb
cp -R ../../../solutions/modules/m5-php/u11-php-frameworks/checkpoints/05-show-edit-and-delete/productdb/. productdb/
cd productdb
php artisan migrate
```

(do checkpoint 02's step 4, the `.env` settings, before `migrate`).

## Steps

Do these in order. Each ends with a check.

1. **Seeder.** Make one:

   ```sh
   php artisan make:seeder ProductSeeder
   ```

   In its `run()` method, add these four products with `Product::updateOrCreate(['code' => ...], [...])`, and `use App\Models\Product;` at the top:

   | Code | Name | Quantity | Price |
   |---|---|---|---|
   | `SF-i14` | iPhone 14 Pro Max | 30 | 1200 |
   | `LTOP-FW-16` | Framework Laptop 16" | 20 | 2000 |
   | `LTOP-MBP2023` | 2023 MacBook Pro M3 | 15 | 2700 |
   | `GCON-SD-01` | Steam Deck OLED 256GB | 20 | 479 |

   Run it **twice**: `php artisan db:seed --class=ProductSeeder`. *Check: the list shows each product once, with two pages.*

2. **Factory.** Make one, and give `Product` the `HasFactory` trait:

   ```sh
   php artisan make:factory ProductFactory --model=Product
   ```

   Fill `definition()` so it returns a `code`, `name`, `quantity` (1 to 500), `price` (1.00 to 3000.00) and `description`. `fake()->unique()` keeps codes from repeating. Try it in tinker: `App\Models\Product::factory()->count(20)->create();`. *Check: the list has many pages and the page links work.*

3. **Search.** Make the list searchable by code or name. Change `index()` to take `Request $request`, read `?q=`, and filter inside one grouped `where`. Add a search form above the table, with `method="get"` and an input named `q`, that keeps what was typed. Keep `withQueryString()` after `paginate()`. *Check: `/products?q=deck` shows only the Steam Deck. A search that matches four or more products has working page links that keep `q=`. An empty search shows everything.*

4. **Home page.** Replace the welcome route with `Route::redirect('/', '/products');`. *Check: <http://localhost:8000/> lands on the list.*

5. **Tests.** Laravel makes tests with `php artisan make:test ProductTest`. Run all tests with `php artisan test`. The new project already has two example tests. `ExampleTest` expects `/` to answer 200, so it now fails; change it to expect a redirect to `/products`. Then write your own tests, one per behaviour. A good set: the list shows three to a page, a valid product is stored, an invalid field is refused (try a data provider), a duplicate code is refused when adding and when updating another product, a product can keep its own code, deleting removes the row, and a visitor cannot choose the `id`. *Check: `php artisan test` ends with all tests passing.* Then break something on purpose (for example, remove `|unique:products,code` from a rule) and check that a test fails.

## Think about it

1. Why does the seeder use `updateOrCreate` and not `create`? What would running it twice do with `create` and a unique `code` column?
2. A visitor searches for `%`. What does your query do? (`%` is a wildcard in `LIKE`.) Is that a security problem, or only a quirk?
3. The Delete button submits a form. What would be wrong with making it a link to `/products/3/delete`?
4. Today anyone can add, edit or delete products. Which Laravel pieces would you reach for to require a login (hint: `php artisan route:list` shows middleware columns)? Where would `authorize()` come in?
5. ProductDB returns HTML. What changes if you want it to return JSON for a mobile app, as JobApp's API did in Unit 10?

## Done when

- [ ] The seeder can run twice without duplicating products.
- [ ] `Product::factory()->count(20)->create()` works.
- [ ] Search works by code and by name, and its page links keep the search term.
- [ ] `/` redirects to `/products`.
- [ ] `php artisan test` passes, and fails when you break a rule on purpose.
- [ ] You have written down an answer to each "Think about it" question.

## Previous / Next

Previous: [05 Show, edit and delete](../05-show-edit-and-delete/README.md). Back to the [unit overview](../../README.md).
