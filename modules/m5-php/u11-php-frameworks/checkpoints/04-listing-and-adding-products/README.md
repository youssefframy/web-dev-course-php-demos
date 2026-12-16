# Checkpoint 04: Listing and adding products

## Goal

Build the first working pages of ProductDB: a product list that shows three products to a page, and a form that adds a product, with validation and a confirmation message.

## Concepts

- **Blade** is Laravel's template engine, the counterpart of Twig. A Blade file ends in `.blade.php`. `{{ $value }}` prints a value and *escapes* it, so `<script>` typed into a product name appears as text and does not run. `@extends` and `@yield` build a shared layout, as `{% extends %}` and `{% block %}` did in Twig. `@if`, `@forelse` and `@error` are control structures. A view is rendered with `view('products.index', [...])`: the dot is a folder separator (`resources/views/products/index.blade.php`), and the array holds the variables the template can use.
- **The three jobs of the controller.** `index()` fetches products and passes them to a view. `create()` only shows a form. `store()` receives the submitted form, saves a row and *redirects*. Redirecting after a successful `POST` means a browser refresh does not submit the form again. This is the post, redirect, get pattern.
- **Form requests.** Instead of checking input with `if` statements inside `store()`, you give each action a request class. Laravel builds it, runs its `rules()` *before* `store()` is called, and if a rule fails it redirects back to the form, with the error messages in `$errors` and what the visitor typed available through `old()`. `store()` only runs when the data is valid. A rule such as `required|integer|min:1` is a list of checks separated by `|`. `unique:products,code` asks the database whether that code is already in the `products` table.
- **`validated()` and `all()`.** `$request->validated()` returns only the fields that have rules and passed them. `$request->all()` returns everything the browser sent, including extra fields you did not expect. Always save `validated()`.
- **`authorize()`.** A request class can decide whether the current visitor may make the request at all. Laravel's generated stub returns `false`, which answers every request with `403 Forbidden`. In this app anyone may add products, so it returns `true`.
- **CSRF protection.** Someone else's web page could make your browser send a form to your site while you are logged in. `@csrf` puts a secret token in each form, and Laravel refuses any `POST`, `PUT`, `PATCH` or `DELETE` without a matching one (`419 Page Expired`).
- **Flash messages.** `->withSuccess('...')` stores a message in the session for *one* more request. The layout shows it, and the next page load does not. That is why you changed `SESSION_DRIVER` in checkpoint 02.
- **Pagination.** `paginate(3)` fetches three rows, counts the total, reads the page number from `?page=` in the address, and gives back an object that knows how to draw page links (`$products->links()`). Laravel draws them with Tailwind CSS by default. `Paginator::useBootstrapFive()` switches to Bootstrap classes. That call belongs in `AppServiceProvider`, the class where an app configures itself when it starts.

## Before you start

You need the model, migration and routes from checkpoint 03, and `php artisan serve` running. If you skipped it, create the project and connect it as in checkpoint 02, then copy the reference answer over it and create the tables:

```sh
cd modules/m5-php/u11-php-frameworks
composer create-project laravel/laravel:^13.0 productdb
cp -R ../../../solutions/modules/m5-php/u11-php-frameworks/checkpoints/03-model-migration-and-routes/productdb/. productdb/
cd productdb
```

Then follow checkpoint 02's steps 1 and 4 (the database and `.env`) and run `php artisan migrate`. The answer holds only the files you write, so `.env` and `vendor/` are untouched.

## Steps

1. Create the layout. Make the folder `resources/views/products`, and in it the file `layouts.blade.php`. Every page will sit inside it:

   ```blade
   <!DOCTYPE html>
   <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
   <head>
       <meta charset="UTF-8">
       <meta name="viewport" content="width=device-width, initial-scale=1.0">
       <title>ProductDB</title>
       <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4bw+/aepP/YC94hEpVNVgiZdgIC5+VKNBQNGCHeKRQN+PtmoHDEXuppvnDJzQIu9" crossorigin="anonymous">
       <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
   </head>
   <body data-bs-theme="dark">
       <div class="container">
           <h3 class="mt-3">ProductDB</h3>

           {{-- A message flashed by the controller, for example "Product is deleted successfully." --}}
           @if ($message = Session::get('success'))
               <div class="alert alert-success" role="alert">
                   {{ $message }}
               </div>
           @endif

           @yield('content')
       </div>
       <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js" integrity="sha384-HwwvtgBNo3bZJJLYd8oVXjrBZt8cqVSpeBNS5n7C8IVInixGAoxmnlMuBnhbgrkm" crossorigin="anonymous"></script>
   </body>
   </html>
   ```

   `@yield('content')` is the hole where each page puts its own content, and the alert above it shows the flash message when there is one. The two `integrity` attributes are fingerprints that make the browser refuse a file from the CDN if it was changed, so copy them exactly (or leave the attribute out). Bootstrap's `data-bs-theme="dark"` gives the dark colours.

2. Open `app/Providers/AppServiceProvider.php`. Add the `use` line at the top and the call inside `boot()`:

   ```php
   use Illuminate\Pagination\Paginator;

   public function boot(): void
   {
       Paginator::useBootstrapFive();
   }
   ```

3. Open `app/Http/Controllers/ProductController.php`. Make sure these `use` lines are at the top (the first three are already there), and replace the bodies of `index()`, `create()` and `store()`. Leave the other four methods empty for now:

   ```php
   use App\Http\Requests\StoreProductRequest;
   use App\Http\Requests\UpdateProductRequest;
   use App\Models\Product;
   use Illuminate\Http\RedirectResponse;
   use Illuminate\View\View;

       /**
        * Display a listing of the products, three to a page, newest first.
        *
        * Two products can be saved in the same second, so created_at alone does
        * not give a fixed order. Sorting on id as well keeps the pages stable.
        */
       public function index(): View
       {
           return view('products.index', [
               'products' => Product::latest()->orderByDesc('id')->paginate(3),
           ]);
       }

       /**
        * Show the form for creating a new product.
        */
       public function create(): View
       {
           return view('products.create');
       }

       /**
        * Store a newly created product.
        */
       public function store(StoreProductRequest $request): RedirectResponse
       {
           Product::create($request->validated());

           return redirect()->route('products.index')
               ->withSuccess('New product is added successfully.');
       }
   ```

   `latest()` sorts by `created_at`, newest first. Two products saved in the same second would tie, and a tie has no fixed order, so a product could appear on two pages or none. Sorting by `id` too makes the order fixed.

4. Open `app/Http/Requests/StoreProductRequest.php`. Change `authorize()` to return `true`, and fill in `rules()`:

   ```php
   public function authorize(): bool
   {
       return true;
   }

   public function rules(): array
   {
       return [
           'code' => 'required|string|max:50|unique:products,code',
           'name' => 'required|string|max:250',
           'quantity' => 'required|integer|min:1|max:10000',
           'price' => 'required|numeric|min:0|max:999999.99',
           'description' => 'nullable|string',
       ];
   }
   ```

   `price` has `max:999999.99` because the column is `DECIMAL(8,2)`. A bigger number would pass a bare `required` and then make the database refuse the row, as an error page instead of a friendly message.

5. Create the product list, `resources/views/products/index.blade.php`:

   ```blade
   @extends('products.layouts')

   @section('content')

   <div class="card mt-3">
       <div class="card-header">Product List</div>
       <div class="card-body">
           <a href="{{ route('products.create') }}" class="btn btn-success btn-sm my-2">
               <i class="bi bi-plus-circle"></i> Add New Product
           </a>

           <table class="table table-bordered">
               <thead>
                   <tr>
                       <th scope="col">S#</th>
                       <th scope="col">Code</th>
                       <th scope="col">Name</th>
                       <th scope="col">Quantity</th>
                       <th scope="col">Price</th>
                   </tr>
               </thead>
               <tbody>
                   @forelse ($products as $product)
                   <tr>
                       {{-- firstItem() keeps the numbering going on page 2, 3, ... --}}
                       <th scope="row">{{ $products->firstItem() + $loop->index }}</th>
                       <td>{{ $product->code }}</td>
                       <td>{{ $product->name }}</td>
                       <td>{{ $product->quantity }}</td>
                       <td>{{ $product->price }}</td>
                   </tr>
                   @empty
                   <tr>
                       <td colspan="5">
                           <span class="text-danger"><strong>No Product Found!</strong></span>
                       </td>
                   </tr>
                   @endforelse
               </tbody>
           </table>

           {{ $products->links() }}
       </div>
   </div>

   @endsection
   ```

   `@forelse` loops over the products and runs the `@empty` part when there are none. `$products->firstItem()` is the number of the first product on this page, so page 2 starts counting at 4 and not at 1. The Show, Edit and Delete buttons come in the next checkpoint.

6. Create the add form, `resources/views/products/create.blade.php`:

   ```blade
   @extends('products.layouts')

   @section('content')

   <div class="row justify-content-center mt-3">
       <div class="col-md-8">
           <div class="card">
               <div class="card-header">
                   <div class="float-start">Add New Product</div>
                   <div class="float-end">
                       <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm">&larr; Back</a>
                   </div>
               </div>
               <div class="card-body">
                   <form action="{{ route('products.store') }}" method="post">
                       @csrf

                       <div class="mb-3 row">
                           <label for="code" class="col-md-4 col-form-label text-md-end text-start">Code</label>
                           <div class="col-md-6">
                               <input type="text" class="form-control @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code') }}">
                               @error('code')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <label for="name" class="col-md-4 col-form-label text-md-end text-start">Name</label>
                           <div class="col-md-6">
                               <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}">
                               @error('name')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <label for="quantity" class="col-md-4 col-form-label text-md-end text-start">Quantity</label>
                           <div class="col-md-6">
                               <input type="number" class="form-control @error('quantity') is-invalid @enderror" id="quantity" name="quantity" value="{{ old('quantity') }}">
                               @error('quantity')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <label for="price" class="col-md-4 col-form-label text-md-end text-start">Price</label>
                           <div class="col-md-6">
                               <input type="number" step="0.01" class="form-control @error('price') is-invalid @enderror" id="price" name="price" value="{{ old('price') }}">
                               @error('price')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <label for="description" class="col-md-4 col-form-label text-md-end text-start">Description</label>
                           <div class="col-md-6">
                               <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description">{{ old('description') }}</textarea>
                               @error('description')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <input type="submit" class="col-md-3 offset-md-5 btn btn-primary" value="Add Product">
                       </div>
                   </form>
               </div>
           </div>
       </div>
   </div>

   @endsection
   ```

   Read one field block closely. `old('code')` refills the box with what the visitor typed if validation failed. `@error('code') is-invalid @enderror` adds a red border to that field when it has an error, and `{{ $message }}` inside it is the error text. The form posts to `route('products.store')`, the name you saw in `route:list`.

7. Run it. Open <http://localhost:8000/products>. *Check: the "Product List" card, a green "Add New Product" button, and a table with only a heading row and "No Product Found!".*

8. Add a product with the button: code `GCON-SD-01`, name `Steam Deck OLED 256GB`, quantity `20`, price `479`, any description. *Check: you are back on the list, a green "New product is added successfully." appears above it, and the product is in the table with price `479.00`. Reload the page: the green message is gone and the product stays.* In phpMyAdmin, look at the new row in `products`, including `created_at`.

9. Break the form on purpose. Try each of these, and read the message:

   | What you do | What you see |
   |---|---|
   | Leave the code empty and submit | "The code field is required." The other boxes keep what you typed |
   | Add `GCON-SD-01` again | "The code has already been taken." |
   | Quantity `0` | "The quantity field must be at least 1." |
   | Leave the price empty | "The price field is required." |

10. Add three more products (any codes), so there are four. *Check: the list shows three, newest first, with page links `1` and `2` under the table and the text "Showing 1 to 3 of 4 results". Page 2 shows one product, numbered 4. The address is `/products?page=2`.*

11. Follow along: see what `@csrf` does. In `create.blade.php`, delete the `@csrf` line, reload the form and submit it. *Check: a "419 Page Expired" page.* Put `@csrf` back. In the browser, use *View page source* on the form: find the hidden `_token` field that `@csrf` produced.

## Done when

- [ ] <http://localhost:8000/products> lists products three to a page, with working page links.
- [ ] Adding a valid product redirects to the list with a one-time green message.
- [ ] Each invalid field shows its own message and a red border, and keeps what you typed.
- [ ] A duplicate code is refused by the validation, before the database refuses it.
- [ ] You can say what `@csrf` and `$request->validated()` each protect against.
- [ ] You can say why `store()` redirects, instead of showing the list itself.

## Previous / Next

Previous: [03 Model, migration and routes](../03-model-migration-and-routes/README.md). Next: [05 Show, edit and delete](../05-show-edit-and-delete/README.md).
