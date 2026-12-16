# Checkpoint 05: Show, edit and delete

## Goal

Finish the resource controller: a page for one product, a form to edit it, and a button to delete it, with the list's Action column tying them together.

## Concepts

- **Route model binding.** The route `/products/{product}` has a placeholder, and the controller method `show(Product $product)` has a parameter with the *same name* and a class type. Laravel sees the match, reads the number from the address, runs the equivalent of `Product::findOrFail($id)` and hands you the finished object. If no row has that id, Laravel answers `404 Not Found` for you. You never write the lookup.
- **Method spoofing.** An HTML form can only send `GET` or `POST`. Editing needs `PUT` and deleting needs `DELETE`. `@method('PUT')` adds a hidden field called `_method`, and Laravel treats the request as that verb. The form is still a `POST` underneath, so it needs `@csrf` too.
- **Mass update.** `$product->update($data)` changes the model and saves it in one call, again limited to `$fillable`. Eloquent also refreshes `updated_at` for you.
- **Updating and uniqueness.** `unique:products,code` fails if *any* row has the code, including the product you are editing, so you could never save a product without changing its code. The fix is a third part, `unique:products,code,7`, which means "ignore the row whose id is 7". The edit form's rules therefore have to know which product is being edited, and `$this->product` gives the request access to the one route model binding found.
- **`old()` with a fallback.** On the edit form, `old('name', $product->name)` means: show what the visitor typed if validation just failed, and otherwise show what is in the database.
- **`redirect()->back()`** returns the visitor to the page they came from, here the edit form, so they see the updated values and the success message.
- **Confirming a delete.** A delete is permanent. The Delete button's form has an `onsubmit` that asks the browser to `confirm()` first, and it sends a real `DELETE` request, never a link, because a `GET` link that deletes can be triggered by a search-engine crawler or a pre-loading browser.

## Before you start

You need checkpoint 04's pages working, with a few products in the table. If you skipped it, create the project and connect it as in checkpoint 02, copy the reference answer over it, and create the tables:

```sh
cd modules/m5-php/u11-php-frameworks
composer create-project laravel/laravel:^13.0 productdb
cp -R ../../../solutions/modules/m5-php/u11-php-frameworks/checkpoints/04-listing-and-adding-products/productdb/. productdb/
cd productdb
php artisan migrate
```

Do checkpoint 02's step 4 (`.env`) before `migrate`, and add four or five products with the form.

## Steps

1. Follow along: open the controller. Three of the seven methods have bodies (`index`, `create`, `store`). The other four (`show`, `edit`, `update`, `destroy`) are still empty. Before you write them, note which of them take `Product $product`, and which also take a request.

2. Replace those four methods in `app/Http/Controllers/ProductController.php`. Keep the closing `}` of the class at the end of the file:

   ```php
       /**
        * Display the specified product.
        */
       public function show(Product $product): View
       {
           return view('products.show', [
               'product' => $product,
           ]);
       }

       /**
        * Show the form for editing the specified product.
        */
       public function edit(Product $product): View
       {
           return view('products.edit', [
               'product' => $product,
           ]);
       }

       /**
        * Update the specified product.
        */
       public function update(UpdateProductRequest $request, Product $product): RedirectResponse
       {
           $product->update($request->validated());

           return redirect()->back()
               ->withSuccess('Product is updated successfully.');
       }

       /**
        * Remove the specified product.
        */
       public function destroy(Product $product): RedirectResponse
       {
           $product->delete();

           return redirect()->route('products.index')
               ->withSuccess('Product is deleted successfully.');
       }
   ```

   `store()` and `update()` both save `$request->validated()`, so only fields with a rule can be saved. `$request->all()` would save everything the browser sent.

3. Open `app/Http/Requests/UpdateProductRequest.php`. Set `authorize()` to `true` again, and write the rules. Only the `code` rule differs from the add form:

   ```php
       public function authorize(): bool
       {
           return true;
       }

       public function rules(): array
       {
           return [
               'code' => 'required|string|max:50|unique:products,code,'.$this->product->id,
               'name' => 'required|string|max:250',
               'quantity' => 'required|integer|min:1|max:10000',
               'price' => 'required|numeric|min:0|max:999999.99',
               'description' => 'nullable|string',
           ];
       }
   ```

   Read the `code` rule slowly. The final `.$this->product->id` is joined on with the dot (the PHP string operator), so for product 7 the rule becomes `unique:products,code,7`.

4. Create `resources/views/products/show.blade.php`:

   ```blade
   @extends('products.layouts')

   @section('content')

   <div class="row justify-content-center mt-3">
       <div class="col-md-8">
           <div class="card">
               <div class="card-header">
                   <div class="float-start">Product Information</div>
                   <div class="float-end">
                       <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm">&larr; Back</a>
                   </div>
               </div>
               <div class="card-body">
                   <div class="row">
                       <label class="col-md-4 text-md-end text-start"><strong>Code:</strong></label>
                       <div class="col-md-6">{{ $product->code }}</div>
                   </div>
                   <div class="row">
                       <label class="col-md-4 text-md-end text-start"><strong>Name:</strong></label>
                       <div class="col-md-6">{{ $product->name }}</div>
                   </div>
                   <div class="row">
                       <label class="col-md-4 text-md-end text-start"><strong>Quantity:</strong></label>
                       <div class="col-md-6">{{ $product->quantity }}</div>
                   </div>
                   <div class="row">
                       <label class="col-md-4 text-md-end text-start"><strong>Price:</strong></label>
                       <div class="col-md-6">{{ $product->price }}</div>
                   </div>
                   <div class="row">
                       <label class="col-md-4 text-md-end text-start"><strong>Description:</strong></label>
                       <div class="col-md-6">{{ $product->description }}</div>
                   </div>
               </div>
           </div>
       </div>
   </div>

   @endsection
   ```

5. Create `resources/views/products/edit.blade.php`. It is the add form, with the title changed, `@method('PUT')`, the form posted to `products.update`, and every field starting from the product's current value:

   ```blade
   @extends('products.layouts')

   @section('content')

   <div class="row justify-content-center mt-3">
       <div class="col-md-8">
           <div class="card">
               <div class="card-header">
                   <div class="float-start">Edit Product</div>
                   <div class="float-end">
                       <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm">&larr; Back</a>
                   </div>
               </div>
               <div class="card-body">
                   <form action="{{ route('products.update', $product->id) }}" method="post">
                       @csrf
                       @method('PUT')

                       {{-- old() holds what the visitor just typed after a failed save; otherwise show the stored value. --}}
                       <div class="mb-3 row">
                           <label for="code" class="col-md-4 col-form-label text-md-end text-start">Code</label>
                           <div class="col-md-6">
                               <input type="text" class="form-control @error('code') is-invalid @enderror" id="code" name="code" value="{{ old('code', $product->code) }}">
                               @error('code')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <label for="name" class="col-md-4 col-form-label text-md-end text-start">Name</label>
                           <div class="col-md-6">
                               <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $product->name) }}">
                               @error('name')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <label for="quantity" class="col-md-4 col-form-label text-md-end text-start">Quantity</label>
                           <div class="col-md-6">
                               <input type="number" class="form-control @error('quantity') is-invalid @enderror" id="quantity" name="quantity" value="{{ old('quantity', $product->quantity) }}">
                               @error('quantity')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <label for="price" class="col-md-4 col-form-label text-md-end text-start">Price</label>
                           <div class="col-md-6">
                               <input type="number" step="0.01" class="form-control @error('price') is-invalid @enderror" id="price" name="price" value="{{ old('price', $product->price) }}">
                               @error('price')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <label for="description" class="col-md-4 col-form-label text-md-end text-start">Description</label>
                           <div class="col-md-6">
                               <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description">{{ old('description', $product->description) }}</textarea>
                               @error('description')
                                   <span class="text-danger">{{ $message }}</span>
                               @enderror
                           </div>
                       </div>

                       <div class="mb-3 row">
                           <input type="submit" class="col-md-3 offset-md-5 btn btn-primary" value="Update">
                       </div>
                   </form>
               </div>
           </div>
       </div>
   </div>

   @endsection
   ```

6. Add the Action column to the list, in `resources/views/products/index.blade.php`. Three changes:

   - In the heading row, add after Price: `<th scope="col">Action</th>`
   - In the `@forelse` row, add this cell after the price cell:

   ```blade
                       <td>
                           <form action="{{ route('products.destroy', $product->id) }}" method="post"
                                 onsubmit="return confirm('Delete {{ $product->name }}?');">
                               @csrf
                               @method('DELETE')

                               <a href="{{ route('products.show', $product->id) }}" class="btn btn-warning btn-sm">
                                   <i class="bi bi-eye"></i> Show
                               </a>
                               <a href="{{ route('products.edit', $product->id) }}" class="btn btn-primary btn-sm">
                                   <i class="bi bi-pencil-square"></i> Edit
                               </a>
                               <button type="submit" class="btn btn-danger btn-sm">
                                   <i class="bi bi-trash"></i> Delete
                               </button>
                           </form>
                       </td>
   ```

   - In the `@empty` row, change `colspan="5"` to `colspan="6"`, so the message spans the new column.

7. Run it. *Check: every row of the list has a yellow Show, a blue Edit and a red Delete button.* Click **Show**. *Check: the product's details, and a Back button. The address is `/products/3` (the id).*

8. Click **Edit** on a product, change the quantity and save. *Check: you stay on the edit form, a green "Product is updated successfully." appears, and the box shows the new quantity. Go back to the list: the quantity is changed there too. In phpMyAdmin, `updated_at` is newer than `created_at`.*

9. Check the uniqueness rule from both sides:

   | What you do | What you should see |
   |---|---|
   | Save the edit form without changing the code | It saves. The product may keep its own code |
   | Change the code to one that another product has | "The code has already been taken." and nothing is saved |
   | Clear the name and save | "The name field is required." |

10. Click **Delete** on a product and choose Cancel. *Check: nothing happens.* Click Delete again and choose OK. *Check: you are back on the list, "Product is deleted successfully." is shown, and the product is gone.*

11. Open <http://localhost:8000/products/99999> (an id that does not exist). *Check: a 404 page, not a PHP error.* Then look again at `php artisan route:list --except-vendor`. Two of the seven routes (`PUT` and `DELETE`) cannot be typed into an address bar. Say how your forms reached them.

## Done when

- [ ] Show, Edit and Delete work from the list.
- [ ] An edit that keeps the same code saves, and an edit that takes another product's code does not.
- [ ] The edit form is filled in with the saved values, and shows the typed values again after a validation error.
- [ ] Delete asks for confirmation, and removes the row.
- [ ] A product id that does not exist gives a 404.
- [ ] You can say why `@method('DELETE')` is used in a form, and why a delete link would be a bad idea.

## Previous / Next

Previous: [04 Listing and adding products](../04-listing-and-adding-products/README.md). Next: [06 Self-study](../06-self-study/README.md).
