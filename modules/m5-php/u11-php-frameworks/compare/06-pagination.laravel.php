<?php
// Laravel: one query, and {{ $products->links() }} in the view draws the page links.
$products = Product::latest()->orderByDesc('id')->paginate(3);
