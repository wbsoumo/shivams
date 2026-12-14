@extends('layouts.admin')

@section('title', 'Import Preview & Validation')
@section('page_title', 'Upload Validation & Preview Report')

@section('page_actions')
    <a href="{{ route('admin.imports.index') }}" class="btn btn-sm btn-light border">Upload Another File</a>
@endsection

@section('content')
    <style>
        tr.shv-row-affected {
            background-color: #FFF8E6 !important;
            box-shadow: inset 4px 0 0 #D97706;
        }
        tr.shv-row-affected:hover {
            background-color: #FEF0C7 !important;
        }
        tr.shv-row-skipped {
            opacity: 0.48;
            background-color: #F9FAFB !important;
        }
        .shv-col-chip {
            cursor: pointer;
            gap: 6px;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .shv-col-chip.is-checked {
            background-color: #FDF1F2 !important;
            border-color: #F4C7CB !important;
            color: #9F1239;
        }
        .shv-diff-pill {
            display: inline-block;
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #FCD34D;
            border-radius: 6px;
            padding: 1px 6px;
            font-size: 11px;
            font-weight: 700;
        }
    </style>

    @php
        $verifyBy = $preview['verify_by'] ?? 'sku';
        $detectedFields = $preview['detected_fields'] ?? [];
        $validItems = $preview['valid_items'] ?? [];
        $initialAffected = collect($validItems)->filter(fn ($i) => !empty($i['changed_fields']))->count();
    @endphp

    <form id="importStageForm" action="{{ route('admin.imports.confirm-stage') }}" method="POST">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="selection_submitted" value="1">

        <div class="row mb-3">
            <div class="col-md-3 col-6">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-info"><i class="fas fa-list"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Total Rows ({{ $verifyBy === 'model_number' ? 'By Model No.' : 'By SKU' }})</span>
                        <span class="info-box-number">{{ $preview['total_rows'] }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-success"><i class="fas fa-check"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Selected / Affected Rows</span>
                        <span class="info-box-number">
                            <span id="shvSelectedCount">{{ $preview['valid_count'] }}</span> / {{ $preview['valid_count'] }}
                            <span id="shvAffectedBadge" class="badge badge-warning ml-1">{{ $initialAffected }} Affected</span>
                        </span>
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
                <button type="submit" id="shvStageSubmitBtn" class="btn btn-shivam btn-block py-3 font-weight-bold shadow-sm">
                    <i class="fas fa-paper-plane mr-1"></i>
                    <span id="shvStageBtnLabel">{{ $preview['valid_count'] > 0 ? 'Send '.$preview['valid_count'].' Row(s) for Review' : 'Log Error Report Only' }}</span>
                </button>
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
                                <th>{{ $verifyBy === 'model_number' ? 'Model No.' : 'SKU' }}</th>
                                <th>Name</th>
                                <th>Validation Error Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($preview['errors'] as $err)
                                @php
                                    $errIdentifier = $verifyBy === 'model_number'
                                        ? ($err['model_number'] ?? '')
                                        : ($err['sku'] ?? '');
                                @endphp
                                <tr>
                                    <td>Row {{ $err['row'] }}</td>
                                    <td><code>{{ $errIdentifier !== '' ? $errIdentifier : 'EMPTY' }}</code></td>
                                    <td>{{ $err['name'] ?? '' }}</td>
                                    <td class="text-danger font-weight-bold">{{ $err['reason'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(!empty($validItems))
            @if(!empty($detectedFields))
                <div class="card shadow-sm mb-3" style="border-top: 3px solid #D97706;">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center py-2" style="gap: 8px;">
                        <h3 class="card-title font-weight-bold mb-0">
                            <i class="fas fa-sliders-h text-warning mr-1"></i>
                            Choose Fields / Columns Affected by This Update
                        </h3>
                        <div>
                            <button type="button" class="btn btn-xs btn-outline-dark" id="shvFieldsAllBtn">Select All Fields</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary ml-1" id="shvFieldsNoneBtn">Clear All Fields</button>
                        </div>
                    </div>
                    <div class="card-body py-2 px-3">
                        <div class="d-flex flex-wrap align-items-center mb-1">
                            @foreach($detectedFields as $fieldKey => $fieldMeta)
                                <label class="shv-col-chip is-checked d-inline-flex align-items-center border rounded px-2 py-1 mr-2 mb-2">
                                    <input type="checkbox" name="selected_fields[]" value="{{ $fieldKey }}" class="shv-preview-field-cb" checked>
                                    <span class="font-weight-bold small">{{ $fieldMeta['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="small text-muted">
                            Unchecking any column keeps the product's existing value unchanged when staged. Rows with changes in the checked columns are highlighted below.
                        </div>
                    </div>
                </div>
            @endif

            <div class="card card-shivam shadow-sm">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                    <h3 class="card-title font-weight-bold mb-0">
                        Valid Rows Preview (Old vs New Values)
                        <span id="shvHighlightLegend" class="badge badge-warning ml-2">{{ $initialAffected }} Affected Highlighted</span>
                    </h3>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                        <button type="button" class="btn btn-xs btn-outline-dark" id="shvRowsAllBtn">Select All Rows</button>
                        <button type="button" class="btn btn-xs btn-outline-warning text-dark font-weight-bold" id="shvRowsAffectedOnlyBtn">Check Affected Only</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" id="shvRowsNoneBtn">Uncheck All Rows</button>
                    </div>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0 small" id="shvPreviewTable">
                        <thead class="bg-light">
                            <tr>
                                <th style="width: 36px;"><input type="checkbox" id="shvSelectAllRows" checked></th>
                                <th>Row</th>
                                <th>Action</th>
                                <th>SKU / Model No.</th>
                                <th>Product, Category &amp; Extra Fields</th>
                                <th>Old WP / RP</th>
                                <th>New WP / RP</th>
                                <th>Stock (Old → New)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($validItems as $item)
                                @php
                                    $old = $item['old_data'] ?? [];
                                    $new = $item['new_data'] ?? [];
                                    $changedFields = $item['changed_fields'] ?? [];
                                    $isInitiallyAffected = $item['action_type'] === 'create' || count($changedFields) > 0;
                                    $oldRp = $old['mrp'] ?? null;
                                    $newRp = $new['mrp'] ?? null;
                                    $extraFields = ['name', 'category', 'warranty', 'model_number', 'min_order_qty', 'unit', 'short_description', 'description', 'image', 'is_new_launch', 'is_featured', 'is_active'];
                                @endphp
                                <tr class="shv-preview-row {{ $isInitiallyAffected ? 'shv-row-affected' : '' }}"
                                    data-action="{{ $item['action_type'] }}"
                                    data-changed-fields='@json($changedFields)'>
                                    <td>
                                        <input type="checkbox" name="selected_rows[]" value="{{ $item['row'] }}" class="shv-preview-row-cb" checked>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold">#{{ $item['row'] }}</div>
                                        <span class="shv-row-status badge {{ $isInitiallyAffected ? 'badge-warning' : 'badge-light border text-muted' }}">
                                            {{ $isInitiallyAffected ? ($item['action_type'] === 'create' ? 'NEW ROW' : 'AFFECTED') : 'NO CHANGE' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $item['action_type'] === 'create' ? 'info' : 'warning' }}">
                                            {{ strtoupper($item['action_type']) }}
                                        </span>
                                    </td>
                                    <td>
                                        <code>{{ $item['sku'] }}</code>
                                        <div class="text-muted">Model: <strong>{{ $item['display_model_number'] ?? ($new['model_number'] ?? $item['sku']) }}</strong></div>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold">{{ $new['name'] ?? ($old['name'] ?? '') }}</div>
                                        @if(!empty($new['category']))
                                            <div class="text-muted">
                                                Cat: {{ $new['category'] }}
                                                @if(!empty($item['category_unmatched']) && empty($item['unmatched_category']))
                                                    <span class="badge badge-warning ml-1">Unmatched — Category kept empty</span>
                                                @endif
                                            </div>
                                        @endif
                                        @if(!empty($item['unmatched_category']))
                                            <div class="text-muted">
                                                Sheet Cat: {{ $item['unmatched_category'] }}
                                                <span class="badge badge-warning ml-1">Unmatched — Category kept unchanged</span>
                                            </div>
                                        @endif
                                        @if(!empty($new['warranty']))
                                            <span class="badge badge-light border">Warranty: {{ $new['warranty'] }}</span>
                                        @endif
                                        @foreach($extraFields as $ef)
                                            @if(in_array($ef, $changedFields, true) && $item['action_type'] === 'update')
                                                @php
                                                    $efLabel = $detectedFields[$ef]['short'] ?? ucfirst($ef);
                                                    $efOld = is_bool($old[$ef] ?? null) ? (($old[$ef] ?? false) ? 'Yes' : 'No') : (($old[$ef] ?? '') !== '' ? $old[$ef] : '—');
                                                    $efNew = is_bool($new[$ef] ?? null) ? (($new[$ef] ?? false) ? 'Yes' : 'No') : (($new[$ef] ?? '') !== '' ? $new[$ef] : '—');
                                                @endphp
                                                <div class="mt-1 shv-diff-pill" data-field-diff="{{ $ef }}">
                                                    {{ $efLabel }}: {{ \Illuminate\Support\Str::limit((string) $efOld, 20) }} → {{ \Illuminate\Support\Str::limit((string) $efNew, 20) }}
                                                </div>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td>
                                        <div>WP: {{ $item['old_price'] !== null ? '₹'.number_format((float)$item['old_price'], 2) : '—' }}</div>
                                        <div class="text-muted">RP: {{ $oldRp !== null ? '₹'.number_format((float)$oldRp, 2) : '—' }}</div>
                                    </td>
                                    <td>
                                        <div data-field-cell="price" data-has-diff="{{ in_array('price', $changedFields, true) ? '1' : '0' }}">
                                            <span class="shv-val-new font-weight-bold {{ in_array('price', $changedFields, true) ? 'text-danger' : 'text-dark' }}">
                                                WP: ₹{{ number_format((float)$item['new_price'], 2) }}
                                            </span>
                                            <span class="shv-val-kept text-muted d-none">
                                                WP: {{ $item['old_price'] !== null ? '₹'.number_format((float)$item['old_price'], 2) : '—' }} <small>(kept)</small>
                                            </span>
                                        </div>
                                        <div data-field-cell="mrp" data-has-diff="{{ in_array('mrp', $changedFields, true) ? '1' : '0' }}">
                                            <span class="shv-val-new {{ in_array('mrp', $changedFields, true) ? 'font-weight-bold text-primary' : 'text-muted' }}">
                                                RP: {{ $newRp !== null ? '₹'.number_format((float)$newRp, 2) : '—' }}
                                            </span>
                                            <span class="shv-val-kept text-muted d-none">
                                                RP: {{ $oldRp !== null ? '₹'.number_format((float)$oldRp, 2) : '—' }} <small>(kept)</small>
                                            </span>
                                        </div>
                                    </td>
                                    <td data-field-cell="stock" data-has-diff="{{ in_array('stock', $changedFields, true) ? '1' : '0' }}">
                                        <div>Old: {{ $old['stock'] ?? '—' }}</div>
                                        <div class="shv-val-new {{ in_array('stock', $changedFields, true) ? 'font-weight-bold text-success' : 'text-muted' }}">
                                            New: {{ $new['stock'] ?? '—' }}
                                        </div>
                                        <div class="shv-val-kept text-muted d-none">
                                            New: {{ $old['stock'] ?? '—' }} <small>(kept)</small>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('importStageForm');
            if (!form) return;

            const fieldCheckboxes = Array.from(form.querySelectorAll('.shv-preview-field-cb'));
            const rowCheckboxes = Array.from(form.querySelectorAll('.shv-preview-row-cb'));
            const selectAllRows = document.getElementById('shvSelectAllRows');
            const selectedCountEl = document.getElementById('shvSelectedCount');
            const affectedBadgeEl = document.getElementById('shvAffectedBadge');
            const highlightLegendEl = document.getElementById('shvHighlightLegend');
            const stageSubmitBtn = document.getElementById('shvStageSubmitBtn');
            const stageBtnLabel = document.getElementById('shvStageBtnLabel');

            function refreshPreviewState() {
                if (rowCheckboxes.length === 0) return;

                const activeFields = new Set(
                    fieldCheckboxes.filter(cb => cb.checked).map(cb => cb.value)
                );

                fieldCheckboxes.forEach(cb => {
                    cb.closest('.shv-col-chip')?.classList.toggle('is-checked', cb.checked);
                });

                // Update per-cell New vs Kept indicators
                form.querySelectorAll('[data-field-cell]').forEach(cell => {
                    const field = cell.dataset.fieldCell;
                    const enabled = activeFields.has(field);
                    const newSpan = cell.querySelector('.shv-val-new');
                    const keptSpan = cell.querySelector('.shv-val-kept');
                    if (newSpan && keptSpan) {
                        newSpan.classList.toggle('d-none', !enabled);
                        keptSpan.classList.toggle('d-none', enabled);
                    }
                });

                form.querySelectorAll('[data-field-diff]').forEach(pill => {
                    const field = pill.dataset.fieldDiff;
                    pill.classList.toggle('d-none', !activeFields.has(field));
                });

                let checkedRows = 0;
                let affectedRows = 0;

                rowCheckboxes.forEach(cb => {
                    const tr = cb.closest('.shv-preview-row');
                    if (!tr) return;

                    let changedFields = [];
                    try {
                        changedFields = JSON.parse(tr.dataset.changedFields || '[]');
                    } catch (e) {
                        changedFields = [];
                    }

                    const isCreate = tr.dataset.action === 'create';
                    const hasActiveChange = isCreate
                        ? activeFields.size > 0
                        : changedFields.some(f => activeFields.has(f));

                    const isChecked = cb.checked;
                    const isAffected = isChecked && hasActiveChange;

                    tr.classList.toggle('shv-row-affected', isAffected);
                    tr.classList.toggle('shv-row-skipped', !isChecked);

                    const statusBadge = tr.querySelector('.shv-row-status');
                    if (statusBadge) {
                        if (!isChecked) {
                            statusBadge.className = 'shv-row-status badge badge-secondary';
                            statusBadge.textContent = 'SKIPPED';
                        } else if (isCreate) {
                            statusBadge.className = 'shv-row-status badge badge-info';
                            statusBadge.textContent = 'NEW ROW';
                        } else if (hasActiveChange) {
                            statusBadge.className = 'shv-row-status badge badge-warning';
                            statusBadge.textContent = 'AFFECTED';
                        } else {
                            statusBadge.className = 'shv-row-status badge badge-light border text-muted';
                            statusBadge.textContent = 'NO CHANGE';
                        }
                    }

                    if (isChecked) checkedRows++;
                    if (isAffected) affectedRows++;
                });

                if (selectAllRows) {
                    selectAllRows.checked = checkedRows === rowCheckboxes.length;
                    selectAllRows.indeterminate = checkedRows > 0 && checkedRows < rowCheckboxes.length;
                }
                if (selectedCountEl) selectedCountEl.textContent = String(checkedRows);
                if (affectedBadgeEl) affectedBadgeEl.textContent = affectedRows + ' Affected';
                if (highlightLegendEl) highlightLegendEl.textContent = affectedRows + ' Affected Highlighted';

                const canSubmit = checkedRows > 0 && (fieldCheckboxes.length === 0 || activeFields.size > 0);
                if (stageSubmitBtn) stageSubmitBtn.disabled = !canSubmit;
                if (stageBtnLabel) {
                    if (!canSubmit) {
                        stageBtnLabel.textContent = 'Select Row(s) & Field(s)';
                    } else {
                        stageBtnLabel.textContent = 'Send ' + checkedRows + ' Row(s) for Review';
                    }
                }
            }

            fieldCheckboxes.forEach(cb => cb.addEventListener('change', refreshPreviewState));
            rowCheckboxes.forEach(cb => cb.addEventListener('change', refreshPreviewState));

            selectAllRows?.addEventListener('change', function () {
                rowCheckboxes.forEach(cb => { cb.checked = selectAllRows.checked; });
                refreshPreviewState();
            });

            document.getElementById('shvFieldsAllBtn')?.addEventListener('click', function () {
                fieldCheckboxes.forEach(cb => { cb.checked = true; });
                refreshPreviewState();
            });

            document.getElementById('shvFieldsNoneBtn')?.addEventListener('click', function () {
                fieldCheckboxes.forEach(cb => { cb.checked = false; });
                refreshPreviewState();
            });

            document.getElementById('shvRowsAllBtn')?.addEventListener('click', function () {
                rowCheckboxes.forEach(cb => { cb.checked = true; });
                refreshPreviewState();
            });

            document.getElementById('shvRowsNoneBtn')?.addEventListener('click', function () {
                rowCheckboxes.forEach(cb => { cb.checked = false; });
                refreshPreviewState();
            });

            document.getElementById('shvRowsAffectedOnlyBtn')?.addEventListener('click', function () {
                const activeFields = new Set(
                    fieldCheckboxes.filter(cb => cb.checked).map(cb => cb.value)
                );
                rowCheckboxes.forEach(cb => {
                    const tr = cb.closest('.shv-preview-row');
                    let changedFields = [];
                    try { changedFields = JSON.parse(tr?.dataset.changedFields || '[]'); } catch (e) {}
                    const isCreate = tr?.dataset.action === 'create';
                    cb.checked = isCreate ? activeFields.size > 0 : changedFields.some(f => activeFields.has(f));
                });
                refreshPreviewState();
            });

            refreshPreviewState();
        });
    </script>
@endpush
