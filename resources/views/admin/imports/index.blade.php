@extends('layouts.admin')

@section('title', 'Bulk Product Import & Price List Update')
@section('page_title', 'Bulk Import & Price List Update (CSV / XLSX)')

@section('page_actions')
    <a href="{{ route('admin.imports.sample', 'xlsx') }}" class="btn btn-sm btn-success mr-1">
        <i class="fas fa-download mr-1"></i> Sample XLSX
    </a>
    <a href="{{ route('admin.imports.sample', 'csv') }}" class="btn btn-sm btn-outline-success mr-1">
        <i class="fas fa-download mr-1"></i> Sample CSV
    </a>
    <a href="{{ route('admin.imports.pending') }}" class="btn btn-sm btn-warning font-weight-bold">
        <i class="fas fa-tasks mr-1"></i> Pending Review Queue
    </a>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <div class="card card-shivam shadow-sm">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-upload text-danger mr-1"></i> Upload Excel (.xlsx) or CSV File</h3>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.imports.preview') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label class="small font-weight-bold">Import Mode *</label>
                            <select name="import_mode" class="form-control" required>
                                <option value="mixed">Bulk Import &amp; Update (Create new SKUs + Update existing SKUs)</option>
                                <option value="price_update">Price List Update Only (Match existing SKUs &amp; reject unknown SKUs)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold">Choose CSV or Excel File (.xlsx, .xls, .csv) *</label>
                            <input type="file" name="file" class="form-control-file" accept=".csv,.xlsx,.xls" required>
                            @error('file')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold">Batch Notes (Optional)</label>
                            <input type="text" name="notes" class="form-control" placeholder="e.g. December Wholesale Rate Revision">
                        </div>

                        <button type="submit" class="btn btn-shivam btn-block font-weight-bold">
                            <i class="fas fa-search mr-1"></i> Validate &amp; Preview Changes
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm" style="border-top: 3px solid #5B21B6;">
                <div class="card-header bg-white">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-info-circle mr-1" style="color: #5B21B6;"></i> How Safe Bulk Upload Works</h3>
                </div>
                <div class="card-body small">
                    <ol class="pl-3 mb-3">
                        <li class="mb-2"><strong>Validation &amp; Error Detection:</strong> Automatically checks for missing SKU, duplicate SKUs inside your file, and invalid or negative prices before staging.</li>
                        <li class="mb-2"><strong>Preview Old vs New:</strong> Review every price or stock change side-by-side before sending to the Pending Review queue.</li>
                        <li class="mb-2"><strong>Pending Review Approval:</strong> No live catalog prices change until Admin approves the staged items.</li>
                        <li class="mb-0"><strong>Automatic Backup &amp; Rollback:</strong> Before applying approved updates, a snapshot backup is saved so any batch can be rolled back in one click.</li>
                    </ol>
                    <div class="p-2 bg-light border rounded">
                        <strong>Supported Columns:</strong>
                        <code>sku</code> (required), <code>model No.</code>, <code>name</code>, <code>category</code>, <code>wp</code> (Wholesale Price), <code>rp</code> (Retail Price), <code>warranty</code>, <code>stock</code>, <code>min_order_qty</code>, <code>unit</code>, <code>short_description</code>, <code>is_new_launch</code>, <code>is_featured</code>, <code>is_active</code>.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Batches -->
    <div class="card shadow-sm mt-2">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h3 class="card-title font-weight-bold">Recent Import Batches</h3>
            <a href="{{ route('admin.imports.history') }}" class="btn btn-xs btn-outline-dark ml-auto">Full History &amp; Rollback</a>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>Batch Code</th>
                        <th>File</th>
                        <th>Rows (Valid / Errors)</th>
                        <th>Status</th>
                        <th>Uploaded</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentBatches as $batch)
                        <tr>
                            <td class="font-weight-bold">{{ $batch->batch_code }}</td>
                            <td>{{ $batch->filename }}</td>
                            <td>
                                <span class="text-success font-weight-bold">{{ $batch->valid_rows }} valid</span>
                                @if($batch->error_rows > 0)
                                    / <span class="text-danger font-weight-bold">{{ $batch->error_rows }} error(s)</span>
                                @endif
                            </td>
                            <td><span class="badge badge-info">{{ str_replace('_', ' ', strtoupper($batch->status)) }}</span></td>
                            <td>{{ $batch->created_at->format('d M Y, h:i A') }}</td>
                            <td class="text-right">
                                <a href="{{ route('admin.imports.batch.show', $batch) }}" class="btn btn-xs btn-outline-dark">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-3 text-muted">No import batches uploaded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
