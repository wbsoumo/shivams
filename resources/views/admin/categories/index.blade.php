@extends('layouts.admin')

@section('title', 'Categories')
@section('page_title', 'Categories Management')

@section('page_actions')
    <a href="{{ route('admin.categories.create') }}" class="btn btn-sm btn-shivam">
        <i class="fas fa-plus mr-1"></i> Add Category
    </a>
@endsection

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>Order</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td>{{ $category->sort_order }}</td>
                            <td><img src="{{ $category->image_url }}" alt="" style="width: 40px; height: 40px; object-fit: contain;"></td>
                            <td class="font-weight-bold">{{ $category->name }}</td>
                            <td><code>{{ $category->slug }}</code></td>
                            <td>{{ $category->products_count }}</td>
                            <td>
                                <form action="{{ route('admin.categories.toggle-status', $category) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-xs {{ $category->is_active ? 'btn-success' : 'btn-secondary' }}">
                                        {{ $category->is_active ? 'Active' : 'Hidden' }}
                                    </button>
                                </form>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-xs btn-outline-primary"><i class="fas fa-edit"></i> Edit</a>
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this category?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No categories created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
