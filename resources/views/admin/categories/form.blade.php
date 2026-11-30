@extends('layouts.admin')

@section('title', $category->exists ? 'Edit Category' : 'Add Category')
@section('page_title', $category->exists ? 'Edit Category: '.$category->name : 'Add Category')

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body">
            <form action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST" enctype="multipart/form-data" class="row">
                @csrf
                @if($category->exists)
                    @method('PUT')
                @endif

                <div class="col-md-5 form-group">
                    <label class="small font-weight-bold">Category Name *</label>
                    <input type="text" name="name" class="form-control" required value="{{ old('name', $category->name) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">URL Slug (Auto if empty)</label>
                    <input type="text" name="slug" class="form-control" value="{{ old('slug', $category->slug) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="small font-weight-bold">Sort Order *</label>
                    <input type="number" min="0" name="sort_order" class="form-control" required value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                </div>
                <div class="col-12 form-group">
                    <label class="small font-weight-bold">Description</label>
                    <textarea name="description" rows="2" class="form-control">{{ old('description', $category->description) }}</textarea>
                </div>
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Category Image</label>
                    <input type="hidden" id="catSelectedImage" name="selected_image" value="{{ old('selected_image', $category->image) }}">
                    <div class="mb-2">
                        <button type="button" class="btn btn-sm btn-outline-danger font-weight-bold" data-media-picker="1" data-mode="single" data-folder="categories" data-target-input="#catSelectedImage" data-target-preview="#catImgPreview">
                            <i class="fas fa-images mr-1"></i> Choose or Upload with Progress
                        </button>
                    </div>
                    <input type="file" name="image" class="form-control-file" accept="image/*">
                    <div class="mt-2">
                        <img id="catImgPreview" src="{{ $category->image ? $category->image_url : '' }}" alt="" class="{{ $category->image ? '' : 'd-none' }}" style="height: 64px; border: 1px solid #E5E7EB; border-radius: 6px; padding: 3px;">
                    </div>
                </div>
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold d-block">Visibility</label>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="cat_active" name="is_active" value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="cat_active">Active on Storefront</label>
                    </div>
                </div>
                <div class="col-12 border-top pt-3">
                    <button type="submit" class="btn btn-shivam px-4">Save Category</button>
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-light border ml-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
