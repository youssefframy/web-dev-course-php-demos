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
