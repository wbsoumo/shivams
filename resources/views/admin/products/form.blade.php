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
                    <label class="font-weight-bold small">Primary Product Image</label>
                    <input type="hidden" id="prodSelectedImage" name="selected_image" value="{{ old('selected_image', $product->image) }}">
                    <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                        <button type="button" class="btn btn-sm btn-outline-danger font-weight-bold" data-media-picker="1" data-mode="single" data-folder="products" data-target-input="#prodSelectedImage" data-target-preview="#prodMainPreview">
                            <i class="fas fa-images mr-1"></i> Choose or Upload with Progress
                        </button>
                        <span class="small text-muted">or direct file:</span>
                    </div>
                    <input type="file" name="image" class="form-control-file" accept="image/*">
                    <div class="mt-2">
                        <img id="prodMainPreview" src="{{ $product->image ? $product->image_url : '' }}" alt="" class="{{ $product->image ? '' : 'd-none' }}" style="height: 80px; border: 1px solid #E5E7EB; border-radius: 8px; padding: 4px; background: #fff;">
                    </div>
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

                <!-- Product Multi-Image Gallery -->
                <div class="col-12 form-group border-top pt-3 mt-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                        <label class="font-weight-bold small mb-0">Product Gallery Images (Multiple Angles / Lifestyle Shots)</label>
                        <button type="button" id="addProductGalleryBtn" class="btn btn-sm btn-dark">
                            <i class="fas fa-plus mr-1"></i> Add / Upload Gallery Images
                        </button>
                    </div>
                    <div id="productGalleryContainer" class="row">
                        @foreach((is_array($product->gallery) ? $product->gallery : []) as $gPath)
                            <div class="col-6 col-sm-3 col-md-2 mb-2 prod-gal-item">
                                <div class="border rounded p-1 bg-light position-relative text-center">
                                    <input type="hidden" name="gallery_images[]" value="{{ $gPath }}">
                                    <img src="{{ asset(ltrim($gPath, '/')) }}" alt="" style="height: 80px; width: 100%; object-fit: contain;">
                                    <button type="button" class="btn btn-xs btn-danger position-absolute remove-gal-btn" style="top: 4px; right: 4px;" title="Remove">&times;</button>
                                </div>
                            </div>
                        @endforeach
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

@push('scripts')
<script>
document.getElementById('addProductGalleryBtn')?.addEventListener('click', function () {
    window.openShivamMediaPicker({
        mode: 'multi',
        defaultFolder: 'products',
        onMultiSelect: function (items) {
            const container = document.getElementById('productGalleryContainer');
            items.forEach(item => {
                const exists = Array.from(container.querySelectorAll('input[name="gallery_images[]"]'))
                    .some(inp => inp.value === item.file_path);
                if (exists) return;

                const col = document.createElement('div');
                col.className = 'col-6 col-sm-3 col-md-2 mb-2 prod-gal-item';
                col.innerHTML = `
                    <div class="border rounded p-1 bg-light position-relative text-center">
                        <input type="hidden" name="gallery_images[]" value="${item.file_path}">
                        <img src="${item.url}" alt="" style="height: 80px; width: 100%; object-fit: contain;">
                        <button type="button" class="btn btn-xs btn-danger position-absolute remove-gal-btn" style="top: 4px; right: 4px;" title="Remove">&times;</button>
                    </div>
                `;
                container.appendChild(col);
            });
        }
    });
});

document.addEventListener('click', function (e) {
    const btn = e.target.closest('.remove-gal-btn');
    if (btn) {
        btn.closest('.prod-gal-item')?.remove();
    }
});
</script>
@endpush
