@extends('layouts.admin')

@section('title', 'Import History & Backup Rollback')
@section('page_title', 'Import History, Validation Logs & Price Backup Rollback')

@section('page_actions')
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-shivam"><i class="fas fa-upload mr-1"></i> New Upload</a>
@endsection

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>Batch Code</th>
                        <th>File &amp; Mode</th>
                        <th>Uploaded By</th>
                        <th>Summary (New / Update / Errors)</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-right">Backup / Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                        <tr>
                            <td class="font-weight-bold">{{ $batch->batch_code }}</td>
                            <td>
                                <div>{{ $batch->filename }}</div>
                                <span class="text-muted">{{ strtoupper($batch->file_type) }} &bull; {{ str_replace('_', ' ', $batch->import_mode) }}</span>
                            </td>
                            <td>{{ $batch->uploader?->name ?? 'Admin' }}</td>
                            <td>
                                <span class="badge badge-info">{{ $batch->new_products_count }} New</span>
                                <span class="badge badge-warning">{{ $batch->updates_count }} Updates</span>
                                @if($batch->error_rows > 0)
                                    <span class="badge badge-danger">{{ $batch->error_rows }} Errors</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $badge = match($batch->status) {
                                        'approved' => 'badge-success',
                                        'partially_approved' => 'badge-primary',
                                        'pending_review' => 'badge-warning',
                                        'rolled_back' => 'badge-dark',
                                        default => 'badge-danger',
                                    };
                                @endphp
                                <span class="badge {{ $badge }}">{{ strtoupper(str_replace('_', ' ', $batch->status)) }}</span>
                            </td>
                            <td>{{ $batch->created_at->format('d M Y, h:i A') }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.imports.batch.show', $batch) }}" class="btn btn-xs btn-outline-dark">Inspect</a>
                                @if(in_array($batch->status, ['approved', 'partially_approved'], true))
                                    <form action="{{ route('admin.imports.batch.rollback', $batch) }}" method="POST" class="d-inline" onsubmit="return confirm('Rollback all approved changes from this batch and restore previous prices?');">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fas fa-undo mr-1"></i> Rollback</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No import batches found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($batches->hasPages())
            <div class="card-footer bg-white d-flex justify-content-end">{{ $batches->links() }}</div>
        @endif
    </div>
@endsection
