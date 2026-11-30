@extends('layouts.admin')

@section('title', 'Product Update Logs')
@section('page_title', 'Product Update & Price Audit Logs')

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('admin.imports.logs') }}" class="row align-items-center">
                <div class="col-md-4 mb-2 mb-md-0">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Filter by SKU...">
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <select name="action" class="form-control form-control-sm">
                        <option value="">All Actions</option>
                        @foreach(['created', 'updated', 'price_updated', 'rolled_back', 'deleted'] as $act)
                            <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $act)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    <a href="{{ route('admin.imports.logs') }}" class="btn btn-sm btn-light border">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>Date / Time</th>
                        <th>SKU</th>
                        <th>Action</th>
                        <th>Admin</th>
                        <th>Old Price &rarr; New Price</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('d M Y, h:i A') }}</td>
                            <td><code>{{ $log->sku }}</code></td>
                            <td>
                                <span class="badge badge-{{ $log->action === 'rolled_back' ? 'dark' : ($log->action === 'price_updated' ? 'warning' : 'info') }}">
                                    {{ strtoupper(str_replace('_', ' ', $log->action)) }}
                                </span>
                            </td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td>
                                @if(isset($log->old_values['price']) || isset($log->new_values['price']))
                                    {{ isset($log->old_values['price']) ? '₹'.number_format((float)$log->old_values['price'], 2) : '—' }}
                                    &rarr;
                                    <strong class="text-danger">{{ isset($log->new_values['price']) ? '₹'.number_format((float)$log->new_values['price'], 2) : '—' }}</strong>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No product update logs recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="card-footer bg-white d-flex justify-content-end">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
