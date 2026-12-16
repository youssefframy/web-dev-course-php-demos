<?php
// Laravel: one call. Only $fillable fields are accepted, and timestamps are filled in.
Product::create($request->validated());

return redirect()->route('products.index')
    ->withSuccess('New product is added successfully.');
