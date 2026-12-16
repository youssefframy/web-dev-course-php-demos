# Checkpoint 03: Model, migration and routes

## Goal

Generate the `Product` model and its files with one command, describe the `products` table in a migration and build it, and register the seven routes a product needs.

## Concepts

- **Eloquent** is Laravel's **object-relational mapper (ORM)**. It maps a class to a table: the `Product` class is the `products` table, an object is one row, and a property is a column. Laravel works out the table name from the class name (`Product` becomes `products`), and assumes an `id` primary key and `created_at` and `updated_at` columns. You write `Product::create([...])` and `Product::find(1)` instead of `INSERT` and `SELECT` with PDO.
- **A migration** is a PHP file that describes a change to the database. Its `up()` method makes the change and its `down()` method undoes it. Think of migrations as version control for your tables: anyone who runs `php artisan migrate` gets the same tables you have, in the same order, and a `migrations` table records which files have already run. The column types (`string`, `integer`, `decimal`) belong to the `Blueprint` class, not to MariaDB, so the same migration works on other databases too.
- **A batch.** Every `migrate` run labels the migrations it ran with the next batch number. `migrate:rollback` undoes one whole batch, or just the last few migrations with `--step`.
- **Mass assignment** means giving a model an array of fields at once, as in `Product::create($data)`. If the array came from a form, a visitor could add fields you never meant to offer (`id`, `created_at`, an `is_admin` flag). `$fillable` is a whitelist: only the fields listed there are accepted, and the rest are ignored.
- **A resource controller** is a controller with the seven methods that nearly every table needs (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`), named by convention. **A resource route** (`Route::resource`) connects the standard URLs to those seven methods in one line. In Unit 10 you wrote each `$router->map(...)` line yourself.
- **`artisan make:model`** writes the files for you. The flags used here: `-m` also makes a migration, `-c` a controller, `-r` makes that controller a *resource* controller, and `--requests` makes two form request classes for validating input (checkpoint 04).

## Before you start

You need the `productdb` project from checkpoint 02, connected to `productDB`. If you skipped it, create it and connect it by following checkpoint 02's steps 1, 2 and 4 (the answers do not contain `.env`, because it holds your own database settings).

## Steps

1. Follow along: generate the model and its helper files. In the `productdb` folder:

   ```sh
   php artisan make:model Product -mcr --requests
   ```

   *Check: five lines saying `created successfully`: `app/Models/Product.php`, a `..._create_products_table.php` migration in `database/migrations/`, `app/Http/Requests/StoreProductRequest.php`, `app/Http/Requests/UpdateProductRequest.php` and `app/Http/Controllers/ProductController.php`.*

2. Open each new file and read it before you change anything. `Product` is an empty class. The migration has an empty-ish `up()` and a `down()` that drops the table. `ProductController` has seven empty methods. The two request classes each have `authorize()` returning `false` and an empty `rules()` array. Notice the number in the migration's file name: it is the date and time you ran the command, so yours is different from anyone else's. Laravel runs migrations in file-name order.

3. Describe the table. In the migration, replace the body of `up()` so it reads:

   ```php
   Schema::create('products', function (Blueprint $table) {
       $table->id();
       $table->string('code')->unique();
       $table->string('name');
       $table->integer('quantity');
       $table->decimal('price', 8, 2);
       $table->text('description')->nullable();
       $table->timestamps();
   });
   ```

   `id()` is an auto-incrementing primary key. `string()` is a `VARCHAR(255)`. `unique()` adds a unique index, so two products cannot share a code. `decimal('price', 8, 2)` is `DECIMAL(8,2)`: money is stored as an exact decimal, never a float, as in Module 4. `nullable()` allows `NULL`, so a description is optional. `timestamps()` adds `created_at` and `updated_at`, which Eloquent fills in for you. Leave `down()` as it is.

4. Run the migrations:

   ```sh
   php artisan migrate
   ```

   *Check: four lines ending in `DONE`: `create_users_table`, `create_cache_table`, `create_jobs_table` and `create_products_table`.* The first three come with every new Laravel project. In phpMyAdmin, open `productDB`: it now has `cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `products`, `sessions` and `users`. Open the `products` table's *Structure* tab and compare it with the migration, then open the `migrations` table: four rows, all in batch `1`.

5. Follow along: undo and redo the last migration, to see `down()` work.

   ```sh
   php artisan migrate:status
   php artisan migrate:rollback --step=1
   php artisan migrate:status
   php artisan migrate
   ```

   *Check: after the rollback, `create_products_table` shows `Pending` and the `products` table is gone from phpMyAdmin. After the last command it is back.* Do not run `migrate:rollback` without `--step=1` here: all four migrations ran in batch 1, so it would drop every table.

6. Allow mass assignment. Open `app/Models/Product.php` and make it:

   ```php
   <?php

   namespace App\Models;

   use Illuminate\Database\Eloquent\Model;

   class Product extends Model
   {
       protected $fillable = [
           'code',
           'name',
           'quantity',
           'price',
           'description',
       ];
   }
   ```

7. Try the model without a web page. `tinker` is a console where you can run PHP against your project:

   ```sh
   php artisan tinker
   ```

   At the prompt, type each line:

   ```php
   $p = App\Models\Product::create(['code' => 'T-1', 'name' => 'Tinker test', 'quantity' => 2, 'price' => 9.5, 'id' => 77]);
   $p->id
   $p->created_at
   App\Models\Product::count()
   $p->delete()
   exit
   ```

   *Check: `$p->id` is `1`, not `77`, because `id` is not in `$fillable` and was ignored. `created_at` has a date and time you never set. `count()` gives `1`.* In phpMyAdmin you can see the row before `delete()` removes it.

8. Register the routes. Open `routes/web.php`. Add the controller at the top, and the resource route at the bottom. Keep the existing `/` route:

   ```php
   <?php

   use App\Http\Controllers\ProductController;
   use Illuminate\Support\Facades\Route;

   Route::get('/', function () {
       return view('welcome');
   });

   Route::resource('products', ProductController::class);
   ```

9. List the routes Laravel now has:

   ```sh
   php artisan route:list --except-vendor
   ```

   *Check: eight lines, `/` and seven for `products`.* The seven are:

   | Method | URI | Name | Controller method | Purpose |
   |---|---|---|---|---|
   | GET | `/products` | `products.index` | `index` | List all products |
   | GET | `/products/create` | `products.create` | `create` | Show the add form |
   | POST | `/products` | `products.store` | `store` | Save a new product |
   | GET | `/products/{product}` | `products.show` | `show` | Show one product |
   | GET | `/products/{product}/edit` | `products.edit` | `edit` | Show the edit form |
   | PUT or PATCH | `/products/{product}` | `products.update` | `update` | Save changes |
   | DELETE | `/products/{product}` | `products.destroy` | `destroy` | Delete a product |

   Look at the **Name** column. You will use these names, with the `route()` function, in the views instead of typing URLs.

10. With `php artisan serve` running, open <http://localhost:8000/products>. *Check: a blank page and no error.* The route works and reaches `ProductController@index`, which is empty, so it answers with nothing. The next checkpoint writes it.

## Done when

- [ ] The `products` table exists in `productDB`, with the columns and types from the migration.
- [ ] `migrate:rollback --step=1` removes the table and `migrate` brings it back.
- [ ] In tinker, `Product::create` ignores an `id` you pass in.
- [ ] `php artisan route:list --except-vendor` shows the seven product routes.
- [ ] You can say what `$fillable` protects you from, and why a migration is better than editing the table by hand in phpMyAdmin.

## Previous / Next

Previous: [02 Creating a Laravel project](../02-creating-a-laravel-project/README.md). Next: [04 Listing and adding products](../04-listing-and-adding-products/README.md).
