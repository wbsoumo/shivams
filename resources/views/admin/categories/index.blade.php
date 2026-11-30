@extends('layouts.admin')

@section('title', 'Categories')
@section('page_title', 'Categories Management')
@section('page_subtitle', 'Organize storefront categories, icons, display order & active status')

@section('page_actions')
    <a href="{{ route('admin.categories.create') }}" class="btn btn-sm btn-shivam">
        <i class="fas fa-plus"></i> Add Category
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th style="width: 70px;">Order</th>
                        <th style="width: 64px;">Image</th>
                        <th>Category Name</th>
                        <th>Slug</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td class="tabular-nums font-weight-bold">{{ $category->sort_order }}</td>
                            <td>
                                <img src="{{ $category->image_url }}" alt="" class="rounded border bg-light" style="width: 44px; height: 44px; object-fit: contain; padding: 2px;">
                            </td>
                            <td class="font-weight-bold text-dark">{{ $category->name }}</td>
                            <td><code>{{ $category->slug }}</code></td>
                            <td class="tabular-nums">{{ $category->products_count }}</td>
                            <td>
                                <form action="{{ route('admin.categories.toggle-status', $category) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-xs {{ $category->is_active ? 'badge-soft-success' : 'badge-secondary' }}">
                                        {{ $category->is_active ? 'Active' : 'Hidden' }}
                                    </button>
                                </form>
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-xs btn-light border text-dark">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this category?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-light border text-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-5 text-muted">No categories created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
