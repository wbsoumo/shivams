@extends('layouts.admin')

@section('title', 'Batch '.$batch->batch_code)
@section('page_title', 'Import Batch Details: '.$batch->batch_code)

@section('page_actions')
    @if(in_array($batch->status, ['approved', 'partially_approved'], true))
        <form action="{{ route('admin.imports.batch.rollback', $batch) }}" method="POST" class="d-inline" onsubmit="return confirm('Rollback this batch to pre-import prices?');">
            @csrf
            <button type="submit" class="btn btn-sm btn-danger mr-1"><i class="fas fa-undo mr-1"></i> Rollback Batch</button>
        </form>
    @endif
    <a href="{{ route('admin.imports.history') }}" class="btn btn-sm btn-light border">Back to History</a>
@endsection

@section('content')
    <div class="card shadow-sm mb-3">
        <div class="card-body row small">
            <div class="col-md-3"><strong>Filename:</strong> {{ $batch->filename }}</div>
            <div class="col-md-3"><strong>Status:</strong> {{ strtoupper(str_replace('_', ' ', $batch->status)) }}</div>
            <div class="col-md-3"><strong>Uploaded By:</strong> {{ $batch->uploader?->name ?? 'Admin' }}</div>
            <div class="col-md-3"><strong>Date:</strong> {{ $batch->created_at->format('d M Y, h:i A') }}</div>
        </div>
    </div>

    @if(!empty($batch->errors_json))
        <div class="card card-outline card-danger shadow-sm mb-3">
            <div class="card-header bg-white"><h3 class="card-title font-weight-bold text-danger">Validation Errors ({{ count($batch->errors_json) }})</h3></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm mb-0 small">
                    <thead class="bg-light"><tr><th>Row</th><th>SKU</th><th>Error Reason</th></tr></thead>
                    <tbody>
                        @foreach($batch->errors_json as $err)
                            <tr>
                                <td>Row {{ $err['row'] ?? '' }}</td>
                                <td><code>{{ $err['sku'] ?? 'EMPTY' }}</code></td>
                                <td class="text-danger">{{ $err['reason'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card card-shivam shadow-sm">
        <div class="card-header bg-white"><h3 class="card-title font-weight-bold">Batch Items ({{ $items->total() }})</h3></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>SKU</th>
                        <th>Action</th>
                        <th>Product Name</th>
                        <th>Old WP</th>
                        <th>New WP / RP</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td>
                                <code>{{ $item->sku }}</code>
                                @if(!empty($item->new_data['model_number']))
                                    <div class="text-muted">{{ $item->new_data['model_number'] }}</div>
                                @endif
                            </td>
                            <td>{{ strtoupper($item->action_type) }}</td>
                            <td class="font-weight-bold">
                                {{ $item->new_data['name'] ?? '' }}
                                @if(!empty($item->new_data['warranty']))
                                    <div class="small text-muted font-weight-normal">Warranty: {{ $item->new_data['warranty'] }}</div>
                                @endif
                            </td>
                            <td>{{ $item->old_price !== null ? '₹'.number_format((float)$item->old_price, 2) : '—' }}</td>
                            <td>
                                <span class="text-danger font-weight-bold">WP: ₹{{ number_format((float)$item->new_price, 2) }}</span>
                                @if(isset($item->new_data['mrp']) && $item->new_data['mrp'] !== null)
                                    <div class="text-muted">RP: ₹{{ number_format((float)$item->new_data['mrp'], 2) }}</div>
                                @endif
                            </td>
                            <td><span class="badge badge-{{ $item->status === 'approved' ? 'success' : ($item->status === 'rejected' ? 'danger' : 'warning') }}">{{ strtoupper($item->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="card-footer bg-white">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
