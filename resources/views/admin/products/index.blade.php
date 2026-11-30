@extends('layouts.admin')

@section('title', 'Products')
@section('page_title', 'Products Management')

@section('page_actions')
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-outline-danger mr-1">
        <i class="fas fa-file-excel mr-1"></i> Bulk Import / Price Update
    </a>
    <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-shivam">
        <i class="fas fa-plus mr-1"></i> Add Product
    </a>
@endsection

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('admin.products.index') }}" class="row align-items-center">
                <div class="col-md-4 mb-2 mb-md-0">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search by product name or SKU...">
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <select name="category_id" class="form-control form-control-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2 mb-md-0">
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-light border">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>Image</th>
                        <th>SKU</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price / MRP</th>
                        <th>Stock</th>
                        <th>Flags</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td>
                                <img src="{{ $product->image_url }}" alt="" style="width: 44px; height: 44px; object-fit: contain; background: #F9FAFB; border-radius: 6px;">
                            </td>
                            <td><code>{{ $product->sku }}</code></td>
                            <td class="font-weight-bold">{{ $product->name }}</td>
                            <td>{{ $product->category?->name ?? '—' }}</td>
                            <td>
                                <strong class="text-danger">₹{{ number_format((float) $product->price, 2) }}</strong>
                                @if($product->mrp)
                                    <div class="text-muted" style="text-decoration: line-through;">₹{{ number_format((float) $product->mrp, 2) }}</div>
                                @endif
                            </td>
                            <td>{{ $product->stock }} {{ $product->unit }}</td>
                            <td>
                                @if($product->is_new_launch)<span class="badge badge-purple">New</span>@endif
                                @if($product->is_featured)<span class="badge badge-info">Featured</span>@endif
                            </td>
                            <td>
                                <form action="{{ route('admin.products.toggle-status', $product) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-xs {{ $product->is_active ? 'btn-success' : 'btn-secondary' }}">
                                        {{ $product->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-xs btn-outline-primary"><i class="fas fa-edit"></i> Edit</a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-4 text-muted">No products found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="card-footer bg-white d-flex justify-content-end">
                {{ $products->links() }}
            </div>
        @endif
    </div>
@endsection
