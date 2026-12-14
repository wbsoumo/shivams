@extends('layouts.admin')

@section('title', $category->exists ? 'Edit Category' : 'Add Category')
@section('page_title', $category->exists ? 'Edit Category: '.$category->name : 'Add Category')
@section('page_subtitle', 'Configure category title, URL slug, sort order & thumbnail')

@section('page_actions')
    <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-light border"><i class="fas fa-arrow-left"></i> Back</a>
@endsection

@section('content')
    <form action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($category->exists) @method('PUT') @endif

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-layer-group text-danger"></i> Category Details</h3></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Category Name *</label>
                                <input type="text" name="name" class="form-control" required value="{{ old('name', $category->name) }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>URL Slug (Auto-generated if blank)</label>
                                <input type="text" name="slug" class="form-control" value="{{ old('slug', $category->slug) }}">
                            </div>
                            <div class="col-12 form-group">
                                <label>Description</label>
                                <textarea name="description" rows="3" class="form-control">{{ old('description', $category->description) }}</textarea>
                            </div>
                            <div class="col-md-6 form-group mb-md-0">
                                <label>SEO Meta Title (Optional)</label>
                                <input type="text" name="meta_title" maxlength="180" class="form-control" value="{{ old('meta_title', $category->meta_title) }}" placeholder="Leave blank to auto-generate from category name">
                            </div>
                            <div class="col-md-6 form-group mb-0">
                                <label>SEO Meta Description (Optional)</label>
                                <input type="text" name="meta_description" maxlength="320" class="form-control" value="{{ old('meta_description', $category->meta_description) }}" placeholder="Recommended ~150-160 chars for Google & WhatsApp">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-sliders-h text-danger"></i> Display &amp; Media</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Price Control Collection</label>
                            <select name="price_group_id" class="form-control">
                                <option value="">— Default (Follows Main Setting) —</option>
                                @foreach($priceGroups ?? [] as $pg)
                                    <option value="{{ $pg->id }}" {{ (int) old('price_group_id', $category->price_group_id) === $pg->id ? 'selected' : '' }}>
                                        {{ $pg->code }} {{ $pg->name }} ({{ $pg->price_visible ? 'ON' : 'OFF' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Sort Order *</label>
                            <input type="number" min="0" name="sort_order" class="form-control tabular-nums" required value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                        </div>

                        <div class="custom-control custom-switch mb-3">
                            <input class="custom-control-input" type="checkbox" id="cat_active" name="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="cat_active">Active on Storefront</label>
                        </div>

                        <input type="hidden" id="catSelectedImage" name="selected_image" value="{{ old('selected_image', $category->image) }}">
                        <div class="text-center p-3 mb-2 rounded bg-light border">
                            <img id="catImgPreview" src="{{ $category->image ? $category->image_url : asset('uploads/placeholders/category-default.svg') }}" alt="" style="height: 84px; object-fit: contain;">
                        </div>

                        <button type="button" class="btn btn-sm btn-shivam btn-block mb-2" data-media-picker="1" data-mode="single" data-folder="categories" data-target-input="#catSelectedImage" data-target-preview="#catImgPreview">
                            <i class="fas fa-images"></i> Choose or Upload Image
                        </button>
                        <div class="shv-upload-box">
                            <label class="small font-weight-bold mb-1">Or direct file:</label>
                            <input type="file" name="image" class="form-control-file" accept="image/*">
                        </div>

                        <button type="submit" class="btn btn-shivam btn-block mt-3 py-2 font-weight-bold" style="height: 42px;">
                            <i class="fas fa-save mr-1"></i> Save Category
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @if($category->exists)
        <div class="card mt-3 border-warning">
            <div class="card-header bg-white">
                <h3 class="card-title text-dark"><i class="fas fa-code-branch text-warning mr-1"></i> Merge &amp; Remove This Category</h3>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Move all products currently in <strong>{{ $category->name }}</strong> into another category (or leave them uncategorized) and delete <strong>{{ $category->name }}</strong>.
                </p>
                <form action="{{ route('admin.categories.merge', $category) }}" method="POST" class="d-flex flex-wrap align-items-center" style="gap: 10px;" onsubmit="return confirm('Move all products from {{ addslashes($category->name) }} and permanently delete this category?');">
                    @csrf
                    <select name="target_category_id" class="form-control" style="max-width: 340px;">
                        <option value="">— None (Leave products uncategorized / null) —</option>
                        @foreach($otherCategories ?? [] as $other)
                            <option value="{{ $other->id }}">{{ $other->name }} ({{ $other->products_count }} products)</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-warning font-weight-bold">
                        <i class="fas fa-compress-arrows-alt mr-1"></i> Merge Products &amp; Delete Category
                    </button>
                </form>
            </div>
        </div>
    @endif
@endsection
