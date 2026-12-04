@extends('layouts.admin')

@section('title', 'Import Preview & Validation')
@section('page_title', 'Upload Validation & Preview Report')

@section('page_actions')
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-light border">Upload Another File</a>
@endsection

@section('content')
    <div class="row mb-3">
        <div class="col-md-3 col-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-info"><i class="fas fa-list"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Rows</span>
                    <span class="info-box-number">{{ $preview['total_rows'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-success"><i class="fas fa-check"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Valid Changes</span>
                    <span class="info-box-number">{{ $preview['valid_count'] }} ({{ $preview['new_count'] }} new, {{ $preview['update_count'] }} updates)</span>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="info-box shadow-sm">
                <span class="info-box-icon bg-danger"><i class="fas fa-exclamation-triangle"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Error Rows</span>
                    <span class="info-box-number">{{ $preview['error_count'] }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6 d-flex align-items-center">
            <form action="{{ route('admin.imports.confirm-stage') }}" method="POST" class="w-100">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <button type="submit" class="btn btn-shivam btn-block py-3 font-weight-bold shadow-sm">
                    <i class="fas fa-paper-plane mr-1"></i>
                    {{ $preview['valid_count'] > 0 ? 'Stage '.$preview['valid_count'].' Row(s) to Pending Review' : 'Log Error Report Only' }}
                </button>
            </form>
        </div>
    </div>

    @if(!empty($preview['errors']))
        <div class="card card-outline card-danger shadow-sm mb-4">
            <div class="card-header bg-white">
                <h3 class="card-title font-weight-bold text-danger"><i class="fas fa-times-circle mr-1"></i> Validation Error Report ({{ count($preview['errors']) }} Rows Excluded)</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-bordered mb-0 small">
                    <thead class="bg-light">
                        <tr>
                            <th>Excel Row #</th>
                            <th>SKU</th>
                            <th>Name</th>
                            <th>Validation Error Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($preview['errors'] as $err)
                            <tr>
                                <td>Row {{ $err['row'] }}</td>
                                <td><code>{{ $err['sku'] ?: 'EMPTY' }}</code></td>
                                <td>{{ $err['name'] ?? '' }}</td>
                                <td class="text-danger font-weight-bold">{{ $err['reason'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if(!empty($preview['valid_items']))
        <div class="card card-shivam shadow-sm">
            <div class="card-header bg-white">
                <h3 class="card-title font-weight-bold">Valid Rows Preview (Old vs New Values)</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="bg-light">
                        <tr>
                            <th>Row</th>
                            <th>Action</th>
                            <th>SKU / Model No.</th>
                            <th>Product &amp; Warranty</th>
                            <th>Old WP / RP</th>
                            <th>New WP / RP</th>
                            <th>Old Stock</th>
                            <th>New Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($preview['valid_items'] as $item)
                            @php
                                $oldRp = $item['old_data']['mrp'] ?? null;
                                $newRp = $item['new_data']['mrp'] ?? null;
                            @endphp
                            <tr>
                                <td>{{ $item['row'] }}</td>
                                <td>
                                    <span class="badge badge-{{ $item['action_type'] === 'create' ? 'info' : 'warning' }}">
                                        {{ strtoupper($item['action_type']) }}
                                    </span>
                                </td>
                                <td>
                                    <code>{{ $item['sku'] }}</code>
                                    @if(!empty($item['new_data']['model_number']))
                                        <div class="text-muted">Model: {{ $item['new_data']['model_number'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-weight-bold">{{ $item['new_data']['name'] ?? '' }}</div>
                                    @if(!empty($item['new_data']['warranty']))
                                        <span class="badge badge-light border">Warranty: {{ $item['new_data']['warranty'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div>WP: {{ $item['old_price'] !== null ? '₹'.number_format((float)$item['old_price'], 2) : '—' }}</div>
                                    <div class="text-muted">RP: {{ $oldRp !== null ? '₹'.number_format((float)$oldRp, 2) : '—' }}</div>
                                </td>
                                <td>
                                    <div class="font-weight-bold text-danger">WP: ₹{{ number_format((float)$item['new_price'], 2) }}</div>
                                    <div class="text-muted">RP: {{ $newRp !== null ? '₹'.number_format((float)$newRp, 2) : '—' }}</div>
                                </td>
                                <td>{{ $item['old_data']['stock'] ?? '—' }}</td>
                                <td>{{ $item['new_data']['stock'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
