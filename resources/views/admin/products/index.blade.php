@extends('layouts.admin')

@section('title', 'Products')
@section('page_title', 'Products Catalog')
@section('page_subtitle', 'Manage SKUs, pricing, stock levels, gallery images & storefront visibility')

@section('page_actions')
    <a href="{{ route('admin.products.arrange') }}" class="btn btn-sm btn-outline-dark">
        <i class="fas fa-grip-vertical text-danger"></i>
        <span>Arrange Products</span>
    </a>
    <a href="{{ route('admin.products.export.index', request()->only(['q', 'category_id', 'status', 'sort'])) }}" class="btn btn-sm btn-outline-dark">
        <i class="fas fa-file-export text-danger"></i>
        <span>Export</span>
    </a>
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-light border">
        <i class="fas fa-file-excel text-danger"></i>
        <span>Bulk Import / Price Update</span>
    </a>
    <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-shivam">
        <i class="fas fa-plus"></i>
        <span>Add Product</span>
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('admin.products.index') }}" class="shv-filter-bar">
                <div class="shv-filter-grow">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search by product name, model number, or SKU...">
                </div>
                <div class="shv-filter-select" style="flex: 0 1 175px;">
                    <select name="category_id" class="form-control">
                        <option value="">All Categories</option>
                        <option value="uncategorized" {{ request('category_id') === 'uncategorized' ? 'selected' : '' }}>Uncategorized (No Category)</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="shv-filter-select" style="flex: 0 1 125px;">
                    <select name="status" class="form-control">
                        <option value="">All Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="shv-filter-select" style="flex: 0 1 180px;">
                    <select name="sort" class="form-control" aria-label="Sort products">
                        <option value="category_order" {{ ($sort ?? 'category_order') === 'category_order' ? 'selected' : '' }}>Category Order (Default)</option>
                        <option value="oldest" {{ ($sort ?? 'category_order') === 'oldest' ? 'selected' : '' }}>Newly Added Last</option>
                        <option value="latest" {{ ($sort ?? 'category_order') === 'latest' ? 'selected' : '' }}>Newest First</option>
                        <option value="arranged" {{ ($sort ?? 'category_order') === 'arranged' ? 'selected' : '' }}>Custom Arrangement</option>
                        <option value="name_asc" {{ ($sort ?? 'category_order') === 'name_asc' ? 'selected' : '' }}>Name (A–Z)</option>
                        <option value="price_asc" {{ ($sort ?? 'category_order') === 'price_asc' ? 'selected' : '' }}>WP: Low to High</option>
                        <option value="price_desc" {{ ($sort ?? 'category_order') === 'price_desc' ? 'selected' : '' }}>WP: High to Low</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-sm btn-dark">Apply Filter</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-light border">Reset</a>
            </form>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th style="width: 68px;">Image</th>
                        <th>Product &amp; SKU</th>
                        <th>Category</th>
                        <th>WP / RP</th>
                        <th>Stock</th>
                        <th>Flags</th>
                        <th>Visibility</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td>
                                <img src="{{ $product->image_url }}" alt="" class="rounded border bg-light" style="width: 46px; height: 46px; object-fit: contain; padding: 2px;">
                            </td>
                            <td>
                                <div class="font-weight-bold text-dark">{{ $product->name }}</div>
                                <div class="mt-1">
                                    <code>{{ $product->sku }}</code>
                                    @if($product->model_number)
                                        <span class="badge badge-light border ml-1">Model: {{ $product->model_number }}</span>
                                    @endif
                                    @if($product->warranty)
                                        <span class="badge badge-soft-success ml-1"><i class="fas fa-shield-alt mr-1"></i>{{ $product->warranty }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>{{ $product->category?->name ?? '—' }}</td>
                            <td class="tabular-nums">
                                <div class="font-weight-bold text-danger">WP: ₹{{ number_format((float) $product->price, 2) }}</div>
                                @if($product->mrp)
                                    <div class="small text-muted">RP: ₹{{ number_format((float) $product->mrp, 2) }}</div>
                                @endif
                            </td>
                            <td class="tabular-nums">{{ $product->stock }} {{ $product->unit }}</td>
                            <td>
                                <div class="d-flex flex-wrap" style="gap: 4px;">
                                    @if($product->is_hot)<span class="badge badge-danger">HOT</span>@endif
                                    @if($product->is_new_launch)<span class="badge badge-soft-purple">New</span>@endif
                                    @if($product->is_featured)<span class="badge badge-soft-info">Featured</span>@endif
                                    @if(!$product->is_hot && !$product->is_new_launch && !$product->is_featured)<span class="text-muted small">—</span>@endif
                                </div>
                            </td>
                            <td>
                                <form action="{{ route('admin.products.toggle-status', $product) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-xs {{ $product->is_active ? 'badge-soft-success' : 'badge-secondary' }}">
                                        <i class="fas {{ $product->is_active ? 'fa-eye' : 'fa-eye-slash' }}"></i>
                                        <span>{{ $product->is_active ? 'Active' : 'Hidden' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-xs btn-light border text-dark">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-light border text-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-5 text-muted">No products match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="card-footer d-flex justify-content-end">
                {{ $products->links() }}
            </div>
        @endif
    </div>
@endsection
