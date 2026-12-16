<?php
// Laravel: one line gives list, create, store, show, edit, update and delete.
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;
Route::redirect('/', '/products');
Route::resource('products', ProductController::class);
