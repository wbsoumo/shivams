@extends('layouts.admin')

@section('title', 'Export Products')
@section('page_title', 'Export Products')
@section('page_subtitle', 'Choose categories, customize columns & order, and export as Excel, CSV, PDF, or JSON')

@section('page_actions')
    <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-light border">
        <i class="fas fa-arrow-left mr-1"></i> Back to Products
    </a>
@endsection

@section('content')
    <form id="shvExportForm" method="POST" action="{{ route('admin.products.export.download') }}">
        @csrf
        <input type="hidden" name="format" id="shvExportFormatInput" value="{{ old('format', 'xlsx') }}">

        <div class="row">
            <!-- Left Column: Category Selection & Filters -->
            <div class="col-lg-5 mb-3">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-layer-group text-danger"></i> 1. Choose Categories &amp; Filters</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label class="d-block">Category Scope</label>
                            <div class="btn-group btn-group-sm w-100" role="group">
                                <label class="btn btn-outline-dark mb-0 {{ old('category_scope', $initialFilters['category_scope']) === 'all' ? 'active' : '' }}">
                                    <input type="radio" name="category_scope" value="all" class="d-none shv-scope-radio"
                                        {{ old('category_scope', $initialFilters['category_scope']) === 'all' ? 'checked' : '' }}>
                                    All Categories
                                </label>
                                <label class="btn btn-outline-dark mb-0 {{ old('category_scope', $initialFilters['category_scope']) === 'selected' ? 'active' : '' }}">
                                    <input type="radio" name="category_scope" value="selected" class="d-none shv-scope-radio"
                                        {{ old('category_scope', $initialFilters['category_scope']) === 'selected' ? 'checked' : '' }}>
                                    Selected Categories
                                </label>
                            </div>
                        </div>

                        @php
                            $selectedCats = array_map('strval', (array) old('categories', $initialFilters['categories']));
                            $isSelectedScope = old('category_scope', $initialFilters['category_scope']) === 'selected';
                        @endphp

                        <div id="shvCategoryPickerBox" class="border rounded p-2 mb-3 bg-light {{ $isSelectedScope ? '' : 'd-none' }}">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                <span class="small font-weight-bold text-dark">Pick Categories</span>
                                <div class="d-flex" style="gap: 6px;">
                                    <button type="button" class="btn btn-xs btn-outline-dark" id="shvCatSelectAll">All</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" id="shvCatClearAll">Clear</button>
                                </div>
                            </div>
                            <div style="max-height: 215px; overflow-y: auto;" class="pr-1">
                                <label class="d-flex align-items-center justify-content-between small py-1 px-2 mb-1 rounded bg-white border" style="cursor: pointer;">
                                    <span>
                                        <input type="checkbox" name="categories[]" value="uncategorized" class="shv-cat-cb mr-1"
                                            {{ in_array('uncategorized', $selectedCats, true) ? 'checked' : '' }}>
                                        <strong>Uncategorized (No Category)</strong>
                                    </span>
                                    <span class="badge badge-light border">{{ $uncategorizedCount }}</span>
                                </label>
                                @foreach($categories as $cat)
                                    <label class="d-flex align-items-center justify-content-between small py-1 px-2 mb-1 rounded bg-white border" style="cursor: pointer;">
                                        <span>
                                            <input type="checkbox" name="categories[]" value="{{ $cat->id }}" class="shv-cat-cb mr-1"
                                                {{ in_array((string) $cat->id, $selectedCats, true) ? 'checked' : '' }}>
                                            {{ $cat->name }}
                                        </span>
                                        <span class="badge badge-light border">{{ $cat->products_count }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-sm-6 form-group">
                                <label>Visibility Status</label>
                                <select name="status" class="form-control form-control-sm shv-export-trigger">
                                    <option value="">All Status</option>
                                    <option value="active" {{ old('status', $initialFilters['status']) === 'active' ? 'selected' : '' }}>Active Only</option>
                                    <option value="inactive" {{ old('status', $initialFilters['status']) === 'inactive' ? 'selected' : '' }}>Inactive / Hidden</option>
                                </select>
                            </div>
                            <div class="col-sm-6 form-group">
                                <label>Product Flag</label>
                                <select name="flag" class="form-control form-control-sm shv-export-trigger">
                                    <option value="">All Products</option>
                                    <option value="featured" {{ old('flag', $initialFilters['flag']) === 'featured' ? 'selected' : '' }}>Featured Only</option>
                                    <option value="new_launch" {{ old('flag', $initialFilters['flag']) === 'new_launch' ? 'selected' : '' }}>New Launches Only</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Search Filter (Optional)</label>
                            <input type="text" name="q" value="{{ old('q', $initialFilters['q']) }}"
                                class="form-control form-control-sm shv-export-trigger"
                                placeholder="Filter by product name, SKU, or Model No...">
                        </div>

                        <div class="form-group mb-0">
                            <label>Sort Order</label>
                            <select name="sort" class="form-control form-control-sm shv-export-trigger">
                                <option value="category_order" {{ old('sort', $initialFilters['sort']) === 'category_order' ? 'selected' : '' }}>Category Order (Default)</option>
                                <option value="oldest" {{ old('sort', $initialFilters['sort']) === 'oldest' ? 'selected' : '' }}>Newly Added Last</option>
                                <option value="latest" {{ old('sort', $initialFilters['sort']) === 'latest' ? 'selected' : '' }}>Newest First</option>
                                <option value="arranged" {{ old('sort', $initialFilters['sort']) === 'arranged' ? 'selected' : '' }}>Custom Arrangement</option>
                                <option value="name_asc" {{ old('sort', $initialFilters['sort']) === 'name_asc' ? 'selected' : '' }}>Name (A–Z)</option>
                                <option value="price_asc" {{ old('sort', $initialFilters['sort']) === 'price_asc' ? 'selected' : '' }}>WP: Low to High</option>
                                <option value="price_desc" {{ old('sort', $initialFilters['sort']) === 'price_desc' ? 'selected' : '' }}>WP: High to Low</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Field Customization & Format Options -->
            <div class="col-lg-7 mb-3">
                <div class="card h-100">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                        <h3 class="card-title mb-0"><i class="fas fa-sliders-h text-danger"></i> 2. Customize Export Columns &amp; Format</h3>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            <button type="button" class="btn btn-xs btn-outline-danger" id="shvPresetImport">Bulk Import Ready</button>
                            <button type="button" class="btn btn-xs btn-outline-dark" id="shvPresetPriceList">Price List</button>
                            <button type="button" class="btn btn-xs btn-outline-dark" id="shvFieldsAll">All Fields</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="shvFieldsNone">Clear</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="small text-muted mb-2">
                            Check the columns you want and use <strong>↑ / ↓</strong> to reorder how they appear in your file.
                        </div>

                        @php
                            $oldFields = old('fields');
                            $selectedFields = is_array($oldFields)
                                ? $oldFields
                                : array_keys(array_filter($availableFields, fn ($m) => $m['default']));

                            $orderedKeys = [];
                            foreach ($selectedFields as $f) {
                                if (isset($availableFields[$f]) && ! in_array($f, $orderedKeys, true)) {
                                    $orderedKeys[] = $f;
                                }
                            }
                            foreach (array_keys($availableFields) as $f) {
                                if (! in_array($f, $orderedKeys, true)) {
                                    $orderedKeys[] = $f;
                                }
                            }
                        @endphp

                        <div id="shvFieldsList" class="border rounded p-2 mb-3 bg-light" style="max-height: 270px; overflow-y: auto;">
                            @foreach($orderedKeys as $fieldKey)
                                @php $meta = $availableFields[$fieldKey]; @endphp
                                <div class="shv-field-row d-flex align-items-center justify-content-between bg-white border rounded px-2 py-1 mb-1" data-field="{{ $fieldKey }}">
                                    <label class="d-flex align-items-center mb-0 flex-fill" style="cursor: pointer; gap: 8px;">
                                        <input type="checkbox" name="fields[]" value="{{ $fieldKey }}" class="shv-field-cb"
                                            {{ in_array($fieldKey, $selectedFields, true) ? 'checked' : '' }}>
                                        <span class="font-weight-bold small text-dark">{{ $meta['label'] }}</span>
                                        <code class="small text-muted">({{ $meta['import_header'] }})</code>
                                    </label>
                                    <div class="btn-group btn-group-xs">
                                        <button type="button" class="btn btn-xs btn-light border shv-move-field" data-dir="-1" title="Move Up">
                                            <i class="fas fa-arrow-up"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-light border shv-move-field" data-dir="1" title="Move Down">
                                            <i class="fas fa-arrow-down"></i>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="row">
                            <div class="col-sm-4 form-group">
                                <label>Column Headers</label>
                                <select name="header_style" id="shvHeaderStyle" class="form-control form-control-sm shv-export-trigger">
                                    <option value="readable" {{ old('header_style', 'readable') === 'readable' ? 'selected' : '' }}>Readable Labels</option>
                                    <option value="import" {{ old('header_style') === 'import' ? 'selected' : '' }}>Bulk Import Headers</option>
                                </select>
                            </div>
                            <div class="col-sm-4 form-group">
                                <label>Yes/No Flags</label>
                                <select name="boolean_format" id="shvBooleanFormat" class="form-control form-control-sm shv-export-trigger">
                                    <option value="yes_no" {{ old('boolean_format', 'yes_no') === 'yes_no' ? 'selected' : '' }}>Yes / No</option>
                                    <option value="binary" {{ old('boolean_format') === 'binary' ? 'selected' : '' }}>1 / 0 (Import)</option>
                                </select>
                            </div>
                            <div class="col-sm-4 form-group">
                                <label>File Name</label>
                                <input type="text" name="filename" value="{{ old('filename', 'shivams-products-'.now()->format('Y-m-d')) }}"
                                    class="form-control form-control-sm" placeholder="shivams-products">
                            </div>
                        </div>

                        <div class="row align-items-center">
                            <div class="col-sm-6 form-group mb-2">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input shv-export-trigger" id="shvIncludeSerial"
                                        name="include_serial" value="1" {{ old('include_serial') ? 'checked' : '' }}>
                                    <label class="custom-control-label small font-weight-bold" for="shvIncludeSerial">
                                        Include Row # (Serial Number) Column
                                    </label>
                                </div>
                            </div>
                            <div class="col-sm-6 form-group mb-2">
                                <input type="text" name="pdf_title" value="{{ old('pdf_title', 'Products Catalog Export') }}"
                                    class="form-control form-control-sm" placeholder="PDF Document Title">
                            </div>
                        </div>

                        <!-- Export Action Bar: Primary Export Excel + Export As Dropdown -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between pt-3 mt-2 border-top" style="gap: 10px;">
                            <div>
                                <span class="badge badge-soft-info px-2 py-1" style="font-size: 12px;">
                                    Matching Products: <strong id="shvExportMatchCount">{{ $initialMatchCount }}</strong>
                                </span>
                            </div>

                            <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                <button type="button" class="btn btn-shivam font-weight-bold shv-export-submit" data-format="xlsx">
                                    <i class="fas fa-file-excel mr-1"></i> Export Excel (.xlsx)
                                </button>

                                <div class="btn-group">
                                    <button type="button" class="btn btn-dark dropdown-toggle font-weight-bold" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="fas fa-download mr-1"></i> Export As
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right shadow-sm">
                                        @foreach($supportedFormats as $fmtKey => $fmtMeta)
                                            @php
                                                $fmtIcon = match ($fmtKey) {
                                                    'xlsx', 'xls' => 'fa-file-excel text-success',
                                                    'csv' => 'fa-file-csv text-primary',
                                                    'pdf' => 'fa-file-pdf text-danger',
                                                    'json' => 'fa-code text-purple',
                                                    default => 'fa-file-download',
                                                };
                                            @endphp
                                            <button type="button" class="dropdown-item d-flex align-items-center shv-export-submit" data-format="{{ $fmtKey }}" style="gap: 8px;">
                                                <i class="fas {{ $fmtIcon }}"></i>
                                                <span>{{ $fmtMeta['label'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Live Table Preview -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0"><i class="fas fa-eye text-danger"></i> Live Export Preview (First 5 Matching Products)</h3>
            <span class="small text-muted" id="shvPreviewStatus">Showing live column layout</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0 small" id="shvExportPreviewTable">
                <thead>
                    <tr>
                        @foreach($initialTable['headers'] as $header)
                            <th>{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($initialTable['rows'] as $row)
                        <tr>
                            @foreach($row as $cell)
                                <td>{{ $cell === '' || $cell === null ? '—' : \Illuminate\Support\Str::limit((string) $cell, 45) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ max(1, count($initialTable['headers'])) }}" class="text-center py-4 text-muted">
                                No products match the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('shvExportForm');
    const formatInput = document.getElementById('shvExportFormatInput');
    const categoryPickerBox = document.getElementById('shvCategoryPickerBox');
    const fieldsList = document.getElementById('shvFieldsList');
    const matchCountEl = document.getElementById('shvExportMatchCount');
    const previewTable = document.getElementById('shvExportPreviewTable');
    const previewStatus = document.getElementById('shvPreviewStatus');
    const headerStyleSelect = document.getElementById('shvHeaderStyle');
    const booleanFormatSelect = document.getElementById('shvBooleanFormat');
    const previewUrl = @json(route('admin.products.export.preview'));
    const csrfToken = @json(csrf_token());

    let previewAbort = null;
    let previewTimer = null;

    function toggleScopeBox() {
        const selectedScope = form.querySelector('input[name="category_scope"]:checked')?.value || 'all';
        form.querySelectorAll('.shv-scope-radio').forEach(function (radio) {
            radio.closest('label')?.classList.toggle('active', radio.checked);
        });
        if (categoryPickerBox) {
            categoryPickerBox.classList.toggle('d-none', selectedScope !== 'selected');
        }
    }

    function escapeHtml(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function truncateCell(val) {
        if (val === null || val === undefined || val === '') return '—';
        const str = String(val);
        return str.length > 45 ? str.slice(0, 42) + '...' : str;
    }

    function refreshPreview() {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(async function () {
            if (previewAbort) previewAbort.abort();
            previewAbort = new AbortController();

            if (previewStatus) previewStatus.textContent = 'Updating preview...';

            try {
                const res = await fetch(previewUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: new FormData(form),
                    signal: previewAbort.signal,
                });

                if (!res.ok) return;
                const data = await res.json();

                if (matchCountEl) {
                    matchCountEl.textContent = data.count ?? 0;
                }

                if (previewTable) {
                    const headers = Array.isArray(data.headers) ? data.headers : [];
                    const rows = Array.isArray(data.rows) ? data.rows : [];
                    const theadHtml = '<tr>' + headers.map(h => '<th>' + escapeHtml(h) + '</th>').join('') + '</tr>';
                    const tbodyHtml = rows.length
                        ? rows.map(row => '<tr>' + row.map(cell => '<td>' + escapeHtml(truncateCell(cell)) + '</td>').join('') + '</tr>').join('')
                        : '<tr><td colspan="' + Math.max(1, headers.length) + '" class="text-center py-4 text-muted">No products match the selected filters.</td></tr>';

                    previewTable.querySelector('thead').innerHTML = theadHtml;
                    previewTable.querySelector('tbody').innerHTML = tbodyHtml;
                }

                if (previewStatus) previewStatus.textContent = 'Showing live column layout';
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                if (previewStatus) previewStatus.textContent = 'Preview ready';
            }
        }, 120);
    }

    form.querySelectorAll('.shv-scope-radio').forEach(function (radio) {
        radio.addEventListener('change', function () {
            toggleScopeBox();
            refreshPreview();
        });
    });

    document.getElementById('shvCatSelectAll')?.addEventListener('click', function () {
        form.querySelectorAll('.shv-cat-cb').forEach(cb => cb.checked = true);
        refreshPreview();
    });

    document.getElementById('shvCatClearAll')?.addEventListener('click', function () {
        form.querySelectorAll('.shv-cat-cb').forEach(cb => cb.checked = false);
        refreshPreview();
    });

    form.querySelectorAll('.shv-cat-cb, .shv-field-cb, .shv-export-trigger').forEach(function (el) {
        const evt = el.tagName === 'INPUT' && el.type === 'text' ? 'input' : 'change';
        el.addEventListener(evt, refreshPreview);
    });

    fieldsList?.addEventListener('click', function (e) {
        const btn = e.target.closest('.shv-move-field');
        if (!btn) return;
        const row = btn.closest('.shv-field-row');
        if (!row) return;
        const dir = parseInt(btn.dataset.dir || '0', 10);
        if (dir < 0 && row.previousElementSibling) {
            fieldsList.insertBefore(row, row.previousElementSibling);
            refreshPreview();
        } else if (dir > 0 && row.nextElementSibling) {
            fieldsList.insertBefore(row.nextElementSibling, row);
            refreshPreview();
        }
    });

    function applyFieldPreset(keys, headerStyle, booleanFormat) {
        const byKey = {};
        fieldsList.querySelectorAll('.shv-field-row').forEach(function (row) {
            const key = row.dataset.field;
            byKey[key] = row;
            const cb = row.querySelector('.shv-field-cb');
            if (cb) cb.checked = keys.includes(key);
        });
        keys.forEach(function (key) {
            if (byKey[key]) fieldsList.appendChild(byKey[key]);
        });
        Object.keys(byKey).forEach(function (key) {
            if (!keys.includes(key)) fieldsList.appendChild(byKey[key]);
        });
        if (headerStyle && headerStyleSelect) headerStyleSelect.value = headerStyle;
        if (booleanFormat && booleanFormatSelect) booleanFormatSelect.value = booleanFormat;
        refreshPreview();
    }

    document.getElementById('shvPresetImport')?.addEventListener('click', function () {
        applyFieldPreset(
            ['sku', 'model_number', 'name', 'category', 'price', 'mrp', 'warranty', 'stock', 'min_order_qty', 'unit', 'short_description', 'is_new_launch', 'is_featured', 'is_active'],
            'import',
            'binary'
        );
    });

    document.getElementById('shvPresetPriceList')?.addEventListener('click', function () {
        applyFieldPreset(
            ['sku', 'model_number', 'name', 'category', 'price', 'mrp', 'warranty', 'min_order_qty', 'unit'],
            'readable',
            'yes_no'
        );
    });

    document.getElementById('shvFieldsAll')?.addEventListener('click', function () {
        fieldsList.querySelectorAll('.shv-field-cb').forEach(cb => cb.checked = true);
        refreshPreview();
    });

    document.getElementById('shvFieldsNone')?.addEventListener('click', function () {
        fieldsList.querySelectorAll('.shv-field-cb').forEach(cb => cb.checked = false);
        refreshPreview();
    });

    document.querySelectorAll('.shv-export-submit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const checkedFields = fieldsList.querySelectorAll('.shv-field-cb:checked').length;
            if (checkedFields === 0) {
                alert('Please select at least one column field to export.');
                return;
            }
            const selectedScope = form.querySelector('input[name="category_scope"]:checked')?.value || 'all';
            if (selectedScope === 'selected' && form.querySelectorAll('.shv-cat-cb:checked').length === 0) {
                alert('Please select at least one category or switch to All Categories.');
                return;
            }
            formatInput.value = btn.dataset.format || 'xlsx';
            form.submit();
        });
    });
});
</script>
@endpush
