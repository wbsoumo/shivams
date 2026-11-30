@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Product' : 'Add Product')
@section('page_title', $product->exists ? 'Edit Product: '.$product->name : 'Add New Product')

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0 pl-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" method="POST" enctype="multipart/form-data" class="row">
                @csrf
                @if($product->exists)
                    @method('PUT')
                @endif

                <div class="col-md-4 form-group">
                    <label class="font-weight-bold small">Product SKU / Code *</label>
                    <input type="text" name="sku" class="form-control" required value="{{ old('sku', $product->sku) }}" placeholder="e.g. SHV-CHG-045">
                </div>
                <div class="col-md-5 form-group">
                    <label class="font-weight-bold small">Product Name *</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $product->name) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="font-weight-bold small">Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">-- Select Category --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 form-group">
                    <label class="font-weight-bold small">Wholesale / Selling Price *</label>
                    <input type="number" step="0.01" min="0" name="price" class="form-control" required value="{{ old('price', $product->price) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="font-weight-bold small">MRP (Optional)</label>
                    <input type="number" step="0.01" min="0" name="mrp" class="form-control" value="{{ old('mrp', $product->mrp) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="font-weight-bold small">Stock *</label>
                    <input type="number" min="0" name="stock" class="form-control" required value="{{ old('stock', $product->stock ?? 0) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="font-weight-bold small">Min Order Qty *</label>
                    <input type="number" min="1" name="min_order_qty" class="form-control" required value="{{ old('min_order_qty', $product->min_order_qty ?? 1) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="font-weight-bold small">Unit *</label>
                    <input type="text" name="unit" class="form-control" required value="{{ old('unit', $product->unit ?? 'Piece') }}">
                </div>

                <div class="col-12 form-group">
                    <label class="font-weight-bold small">Short Description</label>
                    <input type="text" name="short_description" class="form-control" value="{{ old('short_description', $product->short_description) }}" placeholder="One-line highlight shown on product cards">
                </div>

                <div class="col-12 form-group">
                    <label class="font-weight-bold small">Full Description</label>
                    <textarea name="description" rows="4" class="form-control">{{ old('description', $product->description) }}</textarea>
                </div>

                <div class="col-md-6 form-group">
                    <label class="font-weight-bold small">Product Image</label>
                    <input type="file" name="image" class="form-control-file" accept="image/*">
                    @if($product->image)
                        <div class="mt-2">
                            <img src="{{ $product->image_url }}" alt="" style="height: 70px; border: 1px solid #E5E7EB; border-radius: 8px; padding: 4px;">
                        </div>
                    @endif
                </div>

                <div class="col-md-6 form-group">
                    <label class="font-weight-bold small d-block">Visibility &amp; Placement</label>
                    <div class="form-check form-check-inline mt-2">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">Active (Visible to Customers)</label>
                    </div>
                    <div class="form-check form-check-inline mt-2">
                        <input class="form-check-input" type="checkbox" id="is_new_launch" name="is_new_launch" value="1" {{ old('is_new_launch', $product->is_new_launch) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_new_launch">New Launch</label>
                    </div>
                    <div class="form-check form-check-inline mt-2">
                        <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_featured">Featured on Homepage</label>
                    </div>
                </div>

                <div class="col-12 border-top pt-3">
                    <button type="submit" class="btn btn-shivam px-4"><i class="fas fa-save mr-1"></i> Save Product</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-light border ml-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
