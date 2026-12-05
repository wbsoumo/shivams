@extends('layouts.admin')

@section('title', 'Category Price Control (ON/OFF)')
@section('page_title', 'Category Price Control (ON / OFF)')
@section('page_subtitle', 'Independently enable or hide product prices per category and manage category rates')

@section('page_actions')
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-light border">
        <i class="fas fa-file-excel text-danger"></i> Bulk Excel Price Update
    </a>
    <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-shivam">
        <i class="fas fa-plus"></i> Add Product
    </a>
@endsection

@section('content')
    <!-- 3 Independent Category Price & Order Page ON/OFF Cards -->
    <div class="row mb-3">
        @foreach($groups as $group)
            <div class="col-md-4 mb-3">
                <div class="shv-kpi-card">
                    <div class="shv-kpi-top">
                        <div>
                            <div class="shv-kpi-label">Category {{ $group->code }}</div>
                            <h5 class="font-weight-bold mb-1 mt-1" style="font-size: 16px;">{{ $group->name }}</h5>
                            <div class="shv-kpi-sub">{{ $group->products_count }} active product(s)</div>
                        </div>
                        <div class="d-flex flex-column align-items-end" style="gap: 4px;">
                            <span class="badge {{ $group->price_visible ? 'badge-soft-success' : 'badge-soft-danger' }}">
                                {{ $group->price_visible ? 'PRICE ON' : 'PRICE OFF' }}
                            </span>
                            <span class="badge {{ $group->is_active ? 'badge-soft-success' : 'badge-soft-danger' }}">
                                {{ $group->is_active ? 'ORDER PAGE ON' : 'ORDER PAGE OFF' }}
                            </span>
                        </div>
                    </div>

                    <div class="small text-muted mb-3">
                        @if(!$group->is_active)
                            Hidden from the <strong>/order-now</strong> Order Catalog page.
                        @elseif($group->price_visible)
                            Visible on <strong>/order-now</strong> with product prices shown.
                        @else
                            Visible on <strong>/order-now</strong> with prices hidden (ordering remains active).
                        @endif
                    </div>

                    <div class="shv-kpi-footer flex-wrap" style="gap: 8px;">
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            <form action="{{ route('admin.price-control.toggle', $group) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm {{ $group->price_visible ? 'btn-outline-danger' : 'btn-shivam' }}">
                                    <i class="fas {{ $group->price_visible ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                    <span>Price {{ $group->price_visible ? 'OFF' : 'ON' }}</span>
                                </button>
                            </form>
                            <form action="{{ route('admin.price-control.toggle-active', $group) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm {{ $group->is_active ? 'btn-outline-secondary' : 'btn-success' }}">
                                    <i class="fas {{ $group->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    <span>Order {{ $group->is_active ? 'OFF' : 'ON' }}</span>
                                </button>
                            </form>
                        </div>
                        <a href="{{ route('admin.price-control.index', ['group_id' => $group->id]) }}" class="small font-weight-bold text-dark">
                            Edit Prices &rarr;
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Category Price Editor Table -->
    @if($activeGroup)
        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">
                        <i class="fas fa-tags text-danger"></i>
                        <span>{{ $activeGroup->name }} &mdash; Product Prices</span>
                    </h3>
                </div>
                <div class="btn-group btn-group-sm">
                    @foreach($groups as $g)
                        <a href="{{ route('admin.price-control.index', ['group_id' => $g->id]) }}" class="btn {{ $g->id === $activeGroup->id ? 'btn-shivam' : 'btn-light border' }}">
                            {{ $g->code }} {{ $g->name }}
                        </a>
                    @endforeach
                </div>
            </div>

            <form action="{{ route('admin.price-control.update-prices', $activeGroup) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Product / Model</th>
                                <th>Sub-Category</th>
                                <th style="width: 170px;">Wholesale Price - WP (₹)</th>
                                <th style="width: 170px;">Retail Price - RP (₹)</th>
                                <th>Website Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                                <tr>
                                    <td><code>{{ $product->sku }}</code></td>
                                    <td class="font-weight-bold">{{ $product->name }}</td>
                                    <td>{{ $product->category?->name ?? '—' }}</td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="prices[{{ $product->id }}]" value="{{ number_format((float) $product->price, 2, '.', '') }}" class="form-control tabular-nums font-weight-bold" required>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="mrps[{{ $product->id }}]" value="{{ $product->mrp !== null ? number_format((float) $product->mrp, 2, '.', '') : '' }}" class="form-control tabular-nums">
                                    </td>
                                    <td>
                                        <span class="badge {{ $activeGroup->price_visible ? 'badge-soft-success' : 'badge-soft-danger' }}">
                                            {{ $activeGroup->price_visible ? 'Price Visible' : 'Price Hidden' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No products assigned to {{ $activeGroup->name }} yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($products->isNotEmpty())
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Changes apply immediately to {{ $activeGroup->name }} products when saved.</span>
                        <button type="submit" class="btn btn-sm btn-shivam px-4">
                            <i class="fas fa-save"></i> Save {{ $activeGroup->name }} Prices
                        </button>
                    </div>
                @endif
            </form>
        </div>
    @endif
@endsection
