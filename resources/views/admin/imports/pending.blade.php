@extends('layouts.admin')

@section('title', 'Pending Review Queue')
@section('page_title', 'Bulk Import Pending Review (Approve / Reject)')

@section('page_actions')
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-shivam"><i class="fas fa-upload mr-1"></i> New Upload</a>
@endsection

@section('content')
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.imports.pending') }}" class="row align-items-center">
                <div class="col-md-4 mb-2 mb-md-0">
                    <select name="batch_id" class="form-control form-control-sm">
                        <option value="">All Pending Batches</option>
                        @foreach($pendingBatches as $b)
                            <option value="{{ $b->id }}" {{ request('batch_id') == $b->id ? 'selected' : '' }}>{{ $b->batch_code }} ({{ $b->filename }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Filter by SKU...">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    <a href="{{ route('admin.imports.pending') }}" class="btn btn-sm btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    @if(request('batch_id') && ($currentBatch = $pendingBatches->firstWhere('id', (int) request('batch_id'))))
        <div class="alert alert-light border d-flex justify-content-between align-items-center">
            <div class="small">
                <strong>Batch {{ $currentBatch->batch_code }}</strong> ({{ $currentBatch->filename }})
            </div>
            <div>
                <form action="{{ route('admin.imports.batch.approve', $currentBatch) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check-double mr-1"></i> Approve Whole Batch</button>
                </form>
                <form action="{{ route('admin.imports.batch.reject', $currentBatch) }}" method="POST" class="d-inline ml-1">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-times mr-1"></i> Reject Whole Batch</button>
                </form>
            </div>
        </div>
    @endif

    <form id="bulkReviewForm" method="POST">
        @csrf
        <div class="card card-shivam shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                <div>
                    <button type="submit" formaction="{{ route('admin.imports.approve') }}" class="btn btn-sm btn-success font-weight-bold">
                        <i class="fas fa-check mr-1"></i> Approve Selected
                    </button>
                    <button type="submit" formaction="{{ route('admin.imports.reject') }}" class="btn btn-sm btn-outline-danger font-weight-bold ml-1">
                        <i class="fas fa-times mr-1"></i> Reject Selected
                    </button>
                </div>
                <div class="small text-muted">Pending items: {{ $items->total() }}</div>
            </div>

            <div class="card-body p-0 table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="bg-light">
                        <tr>
                            <th style="width: 36px;"><input type="checkbox" id="selectAllPending"></th>
                            <th>Batch</th>
                            <th>Type</th>
                            <th>SKU</th>
                            <th>Old Values</th>
                            <th>New Values</th>
                            <th>Price Change</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            @php
                                $old = $item->old_data ?? [];
                                $new = $item->new_data ?? [];
                            @endphp
                            <tr>
                                <td><input type="checkbox" name="item_ids[]" value="{{ $item->id }}" class="pending-cb"></td>
                                <td><a href="{{ route('admin.imports.batch.show', $item->batch) }}">{{ $item->batch->batch_code }}</a></td>
                                <td>
                                    <span class="badge badge-{{ $item['action_type'] === 'create' ? 'info' : 'warning' }}">
                                        {{ strtoupper($item->action_type) }}
                                    </span>
                                </td>
                                <td><code>{{ $item->sku }}</code></td>
                                <td>
                                    @if($item->action_type === 'create')
                                        <span class="text-muted">New Product</span>
                                    @else
                                        <div><strong>{{ $old['name'] ?? '' }}</strong></div>
                                        <div class="text-muted">Cat: {{ $old['category'] ?? '—' }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div><strong>{{ $new['name'] ?? '' }}</strong></div>
                                    <div class="text-muted">Cat: {{ $new['category'] ?? '—' }}</div>
                                </td>
                                <td>
                                    @if($item->old_price !== null)
                                        <span class="text-muted">₹{{ number_format((float)$item->old_price, 2) }}</span> &rarr;
                                    @endif
                                    <strong class="text-danger">₹{{ number_format((float)$item->new_price, 2) }}</strong>
                                    @if($item->old_price !== null && (float)$item->old_price != (float)$item->new_price)
                                        @php $diff = (float)$item->new_price - (float)$item->old_price; @endphp
                                        <span class="badge badge-{{ $diff > 0 ? 'danger' : 'success' }}">
                                            {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 2) }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if(isset($old['stock']))
                                        {{ $old['stock'] }} &rarr;
                                    @endif
                                    <strong>{{ $new['stock'] ?? 0 }}</strong>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">No pending reviews! All uploaded changes have been processed.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
                <div class="card-footer bg-white d-flex justify-content-end">{{ $items->links() }}</div>
            @endif
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.getElementById('selectAllPending')?.addEventListener('change', function () {
    document.querySelectorAll('.pending-cb').forEach(cb => cb.checked = this.checked);
});
</script>
@endpush
