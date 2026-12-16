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
