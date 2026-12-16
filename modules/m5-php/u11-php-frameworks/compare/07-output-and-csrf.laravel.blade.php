{{-- Laravel (Blade): escaping and the CSRF check are on by default. --}}
<form method="post" action="{{ route('products.store') }}">
    @csrf
    ...
</form>
<td>{{ $product->name }}</td>
