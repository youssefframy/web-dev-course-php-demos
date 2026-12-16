@extends('products.layouts')

@section('content')

<div class="card mt-3">
    <div class="card-header">Product List</div>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center my-2">
            <a href="{{ route('products.create') }}" class="btn btn-success btn-sm">
                <i class="bi bi-plus-circle"></i> Add New Product
            </a>

            {{-- A GET form: the search text travels in the address, as ?q=... --}}
            <form action="{{ route('products.index') }}" method="get" class="d-flex" role="search">
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm me-2" placeholder="Search code or name">
                <button type="submit" class="btn btn-outline-secondary btn-sm">Search</button>
            </form>
        </div>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th scope="col">S#</th>
                    <th scope="col">Code</th>
                    <th scope="col">Name</th>
                    <th scope="col">Quantity</th>
                    <th scope="col">Price</th>
                    <th scope="col">Action</th>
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
                </tr>
                @empty
                <tr>
                    <td colspan="6">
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
