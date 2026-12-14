@extends('layouts.admin')

@section('title', $product->exists ? 'Edit Product' : 'Add Product')
@section('page_title', $product->exists ? 'Edit Product: ' . $product->name : 'Add New Product')
@section('page_subtitle', 'Configure product details, wholesale pricing, stock rules & gallery media')

@section('page_actions')
    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-light border">
        <i class="fas fa-arrow-left"></i> Back to Products
    </a>
@endsection

@section('content')
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1 pl-3 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
        method="POST" enctype="multipart/form-data">
        @csrf
        @if($product->exists)
            @method('PUT')
        @endif

        <div class="row">
            <!-- Left Main Column (8 cols) -->
            <div class="col-lg-8">
                <!-- Card 1: Basic Information -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-info-circle text-danger"></i> Basic Product Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Product Name *</label>
                                <input type="text" name="name" class="form-control" required
                                    value="{{ old('name', $product->name) }}"
                                    placeholder="e.g. Shivam's 45W GaN Fast Charger">
                            </div>
                            <div class="col-md-3 form-group">
                                <label>SKU / Product Code *</label>
                                <input type="text" name="sku" class="form-control" required
                                    value="{{ old('sku', $product->sku) }}" placeholder="e.g. SHV-CHG-045">
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Model Number</label>
                                <input type="text" name="model_number" class="form-control"
                                    value="{{ old('model_number', $product->model_number) }}" placeholder="e.g. SH-NB30">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Category</label>
                                <select name="category_id" class="form-control">
                                    <option value="">-- Select Category --</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Price Control Group</label>
                                <select name="price_group_id" class="form-control">
                                    <option value="">-- Default --</option>
                                    @foreach($priceGroups ?? [] as $pg)
                                        <option value="{{ $pg->id }}" {{ old('price_group_id', $product->price_group_id) == $pg->id ? 'selected' : '' }}>{{ $pg->code }}
                                            {{ $pg->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Short Highlight Summary</label>
                                <input type="text" name="short_description" class="form-control"
                                    value="{{ old('short_description', $product->short_description) }}"
                                    placeholder="One-line feature summary shown on cards">
                            </div>
                            <div class="col-12 form-group mb-0">
                                <label>Full Description</label>
                                <textarea name="description" rows="4" class="form-control"
                                    placeholder="Detailed specifications, warranty terms & retail benefits...">{{ old('description', $product->description) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Pricing & Inventory -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-rupee-sign text-danger"></i> Pricing &amp; Inventory</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Wholesale Price (WP) *</label>
                                <input type="number" step="0.01" min="0" name="price" class="form-control tabular-nums"
                                    required value="{{ old('price', $product->price) }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Retail Price (RP)</label>
                                <input type="number" step="0.01" min="0" name="mrp" class="form-control tabular-nums"
                                    value="{{ old('mrp', $product->mrp) }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Stock Available *</label>
                                <input type="number" min="0" name="stock" class="form-control tabular-nums" required
                                    value="{{ old('stock', $product->stock ?? 0) }}">
                            </div>
                            <div class="col-md-4 form-group mb-md-0">
                                <label>Minimum Order Qty (MOQ) *</label>
                                <input type="number" min="1" name="min_order_qty" class="form-control tabular-nums" required
                                    value="{{ old('min_order_qty', $product->min_order_qty ?? 1) }}">
                            </div>
                            <div class="col-md-4 form-group mb-md-0">
                                <label>Unit Label *</label>
                                <input type="text" name="unit" class="form-control" required
                                    value="{{ old('unit', $product->unit ?? 'Piece') }}" placeholder="Piece / Box / Pack">
                            </div>
                            <div class="col-md-4 form-group mb-0">
                                <label>Warranty (Optional)</label>
                                <input type="text" name="warranty" list="shvWarrantySuggestions" class="form-control"
                                    value="{{ old('warranty', $product->warranty) }}" placeholder="e.g. 6 Months Replacement">
                                <datalist id="shvWarrantySuggestions">
                                    <option value="No Warranty">
                                    <option value="3 Months">
                                    <option value="6 Months">
                                    <option value="6 Months Replacement">
                                    <option value="1 Year">
                                    <option value="1 Year Replacement">
                                </datalist>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Multi-Image Product Gallery -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-images text-danger"></i> Product Gallery Images</h3>
                        <button type="button" id="addProductGalleryBtn" class="btn btn-sm btn-dark">
                            <i class="fas fa-plus"></i> Add / Upload Gallery Images
                        </button>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">Add multiple angles, box shots, or lifestyle images to display in
                            the storefront product gallery.</p>

                        <div class="shv-upload-box mb-3 p-3 rounded border" style="background: #FFF7F8; border-color: #FECDD3 !important;">
                            <label class="small font-weight-bold d-block mb-1" for="productGalleryDirectFiles">
                                <i class="fas fa-cloud-upload-alt text-danger mr-1"></i> Upload Multiple Photos Directly (JPG / PNG / WebP)
                            </label>
                            <input type="file" id="productGalleryDirectFiles" name="gallery_files[]" class="form-control-file" accept="image/*" multiple>
                            <div class="small text-muted mt-1">Select one or multiple photos at once — you can pick additional batches before clicking <strong>Save Product</strong>.</div>
                        </div>

                        <div id="productGalleryPendingRow" class="row d-none"></div>

                        <div id="productGalleryContainer" class="row">
                            @foreach((is_array($product->gallery) ? $product->gallery : []) as $gPath)
                                <div class="col-6 col-sm-3 mb-3 prod-gal-item">
                                    <div class="border rounded p-2 bg-light position-relative text-center h-100">
                                        <input type="hidden" name="gallery_images[]" value="{{ $gPath }}">
                                        <img src="{{ asset(ltrim($gPath, '/')) }}" alt=""
                                            style="height: 92px; width: 100%; object-fit: contain;">
                                        <button type="button" class="btn btn-xs btn-danger position-absolute remove-gal-btn"
                                            style="top: 6px; right: 6px;" title="Remove">&times;</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Card: Search Engine & Social Share SEO (Optional) -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-search text-danger"></i> SEO &amp; Social Share Overrides (Optional)</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12 form-group">
                                <label>Custom Meta Title</label>
                                <input type="text" name="meta_title" maxlength="180" class="form-control"
                                    value="{{ old('meta_title', $product->meta_title) }}"
                                    placeholder="Leave blank to use {{ $product->name ?: 'Product Name' }} automatically">
                            </div>
                            <div class="col-md-12 form-group mb-0">
                                <label>Custom Meta / WhatsApp / X Description</label>
                                <textarea name="meta_description" rows="2" maxlength="320" class="form-control"
                                    placeholder="Leave blank to use Short Description / Full Description automatically">{{ old('meta_description', $product->meta_description) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Sidebar Column (4 cols) -->
            <div class="col-lg-4">
                <!-- Card 4: Visibility & Status -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-sliders-h text-danger"></i> Status &amp; Placement</h3>
                    </div>
                    <div class="card-body">
                        <div class="custom-control custom-switch mb-3">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="is_active">Active (Visible to
                                Customers)</label>
                            <div class="small text-muted">Only active products appear on storefront.</div>
                        </div>

                        <div class="custom-control custom-switch mb-3">
                            <input type="checkbox" class="custom-control-input" id="is_new_launch" name="is_new_launch"
                                value="1" {{ old('is_new_launch', $product->is_new_launch) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="is_new_launch">New Launch</label>
                            <div class="small text-muted">Featured in the New Launches section.</div>
                        </div>

                        <div class="custom-control custom-switch mb-3">
                            <input type="checkbox" class="custom-control-input" id="is_featured" name="is_featured"
                                value="1" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="is_featured">Featured on
                                Homepage</label>
                            <div class="small text-muted">Shown in the homepage Featured grid.</div>
                        </div>

                        <div class="custom-control custom-switch mb-0">
                            <input type="checkbox" class="custom-control-input" id="is_hot" name="is_hot"
                                value="1" {{ old('is_hot', $product->is_hot) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="is_hot">HOT Tag Badge</label>
                            <div class="small text-muted">Show the red HOT ribbon on product cards and detail page.</div>
                        </div>
                    </div>
                </div>

                <!-- Card 5: Primary Thumbnail -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-image text-danger"></i> Primary Image</h3>
                    </div>
                    <div class="card-body">
                        <input type="hidden" id="prodSelectedImage" name="selected_image"
                            value="{{ old('selected_image', $product->image) }}">

                        <div class="text-center p-3 mb-3 rounded bg-light border">
                            <img id="prodMainPreview"
                                src="{{ $product->image ? $product->image_url : asset('uploads/placeholders/product-default.svg') }}"
                                alt="" style="max-height: 180px; width: auto; max-width: 100%; object-fit: contain;">
                        </div>

                        <button type="button" class="btn btn-sm btn-shivam btn-block mb-2" data-media-picker="1"
                            data-mode="single" data-folder="products" data-target-input="#prodSelectedImage"
                            data-target-preview="#prodMainPreview">
                            <i class="fas fa-images"></i> Choose or Upload with Progress
                        </button>

                        <div class="shv-upload-box mt-2">
                            <label class="small font-weight-bold mb-1">Or direct upload:</label>
                            <input type="file" name="image" class="form-control-file" accept="image/*">
                        </div>
                    </div>
                </div>

                <!-- Save Actions Card -->
                <div class="card">
                    <div class="card-body">
                        <button type="submit" class="btn btn-shivam btn-block py-2 font-weight-bold" style="height: 42px;">
                            <i class="fas fa-save mr-1"></i> Save Product
                        </button>
                        <a href="{{ route('admin.products.index') }}" class="btn btn-light border btn-block mt-2">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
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
                        col.className = 'col-6 col-sm-3 mb-3 prod-gal-item';
                        col.innerHTML = `
                            <div class="border rounded p-2 bg-light position-relative text-center h-100">
                                <input type="hidden" name="gallery_images[]" value="${item.file_path}">
                                <img src="${item.url}" alt="" style="height: 92px; width: 100%; object-fit: contain;">
                                <button type="button" class="btn btn-xs btn-danger position-absolute remove-gal-btn" style="top: 6px; right: 6px;" title="Remove">&times;</button>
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

        // Accumulate multi-file selections & preview pending uploads directly on the Product form
        (function () {
            const directInput = document.getElementById('productGalleryDirectFiles');
            const pendingRow = document.getElementById('productGalleryPendingRow');
            if (!directInput || !pendingRow || typeof DataTransfer === 'undefined') return;

            let dt = new DataTransfer();

            function renderPendingFiles() {
                pendingRow.innerHTML = '';
                if (!dt.files.length) {
                    pendingRow.classList.add('d-none');
                    return;
                }
                pendingRow.classList.remove('d-none');

                Array.from(dt.files).forEach(function (file, idx) {
                    const col = document.createElement('div');
                    col.className = 'col-6 col-sm-3 mb-3';
                    const reader = new FileReader();
                    reader.onload = function (ev) {
                        const imgEl = col.querySelector('img');
                        if (imgEl && ev.target?.result) {
                            imgEl.src = String(ev.target.result);
                        }
                    };
                    reader.readAsDataURL(file);

                    col.innerHTML = `
                        <div class="border border-danger rounded p-2 bg-white position-relative text-center h-100">
                            <span class="badge badge-danger position-absolute" style="top: 6px; left: 6px; font-size: 9px;">NEW</span>
                            <img src="" alt="" style="height: 92px; width: 100%; object-fit: contain;">
                            <div class="small text-truncate text-muted mt-1">${file.name}</div>
                            <button type="button" class="btn btn-xs btn-outline-danger position-absolute remove-pending-gal-btn" data-pidx="${idx}" style="top: 6px; right: 6px;" title="Remove">&times;</button>
                        </div>
                    `;
                    pendingRow.appendChild(col);
                });
            }

            directInput.addEventListener('change', function () {
                const picked = Array.from(directInput.files || []);
                if (!picked.length) return;
                picked.forEach(function (f) {
                    const dup = Array.from(dt.files).some(e => e.name === f.name && e.size === f.size);
                    if (!dup) dt.items.add(f);
                });
                directInput.files = dt.files;
                renderPendingFiles();
            });

            pendingRow.addEventListener('click', function (e) {
                const btn = e.target.closest('.remove-pending-gal-btn');
                if (!btn) return;
                const removeIdx = parseInt(btn.dataset.pidx, 10);
                const nextDt = new DataTransfer();
                Array.from(dt.files).forEach(function (f, i) {
                    if (i !== removeIdx) nextDt.items.add(f);
                });
                dt = nextDt;
                directInput.files = dt.files;
                renderPendingFiles();
            });
        })();
    </script>
@endpush