<!-- Reusable Media Gallery Picker & Progress Upload Modal -->
<div class="modal fade" id="shvMediaPickerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title font-weight-bold text-danger">
                    <i class="fas fa-images mr-1"></i> Choose or Upload Image
                </h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <!-- Inline Upload Zone with Progress Bar -->
                <div class="p-3 mb-3 rounded border bg-light">
                    <div class="row align-items-end">
                        <div class="col-md-3 mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Upload Folder</label>
                            <select id="mpUploadFolder" class="form-control form-control-sm">
                                <option value="products">Products</option>
                                <option value="gallery">General Gallery</option>
                                <option value="categories">Categories</option>
                                <option value="banners">Banners</option>
                                <option value="reels">Reels</option>
                                <option value="settings">Branding / Logo</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Upload New Image(s) Directly</label>
                            <input type="file" id="mpUploadInput" class="form-control-file" accept="image/*" multiple>
                        </div>
                        <div class="col-md-3">
                            <button type="button" id="mpUploadStartBtn" class="btn btn-shivam btn-sm btn-block font-weight-bold">
                                <i class="fas fa-upload mr-1"></i> Upload &amp; Select
                            </button>
                        </div>
                    </div>

                    <div id="mpProgressWrap" class="mt-2 d-none">
                        <div class="d-flex justify-content-between small mb-1">
                            <span id="mpProgressStatus" class="font-weight-bold">Uploading...</span>
                            <span id="mpProgressPercent" class="font-weight-bold text-danger">0%</span>
                        </div>
                        <div class="progress" style="height: 12px; border-radius: 999px;">
                            <div id="mpProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-danger" style="width: 0%;"></div>
                        </div>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="row mb-3">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <input type="text" id="mpSearchInput" class="form-control form-control-sm" placeholder="Search gallery images...">
                    </div>
                    <div class="col-md-4 mb-2 mb-md-0">
                        <select id="mpFolderFilter" class="form-control form-control-sm">
                            <option value="all">All Folders</option>
                            <option value="products">Products</option>
                            <option value="categories">Categories</option>
                            <option value="banners">Banners</option>
                            <option value="reels">Reels</option>
                            <option value="settings">Settings / Logo</option>
                            <option value="gallery">General Gallery</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="button" id="mpRefreshBtn" class="btn btn-sm btn-dark btn-block">Filter</button>
                    </div>
                </div>

                <!-- Gallery Grid -->
                <div id="mpGrid" class="row" style="min-height: 220px;"></div>
            </div>
            <div class="modal-footer justify-content-between bg-white">
                <div class="small text-muted" id="mpModeHint">Click an image to select it.</div>
                <div>
                    <button type="button" class="btn btn-sm btn-light border" data-dismiss="modal">Cancel</button>
                    <button type="button" id="mpConfirmMultiBtn" class="btn btn-sm btn-shivam d-none font-weight-bold">
                        <i class="fas fa-check mr-1"></i> Add Selected Images
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.mp-card {
    border: 2px solid #E5E7EB;
    border-radius: 10px;
    padding: 6px;
    cursor: pointer;
    transition: border-color 0.15s, box-shadow 0.15s;
    background: #FFFFFF;
}
.mp-card:hover {
    border-color: #D91E2A;
}
.mp-card.selected {
    border-color: #D91E2A;
    box-shadow: 0 0 0 3px rgba(217, 30, 42, 0.2);
    background: #FDF1F2;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('shvMediaPickerModal');
    if (!modal) return;

    const grid = document.getElementById('mpGrid');
    const searchInput = document.getElementById('mpSearchInput');
    const folderFilter = document.getElementById('mpFolderFilter');
    const uploadFolder = document.getElementById('mpUploadFolder');
    const uploadInput = document.getElementById('mpUploadInput');
    const uploadBtn = document.getElementById('mpUploadStartBtn');
    const progressWrap = document.getElementById('mpProgressWrap');
    const progressBar = document.getElementById('mpProgressBar');
    const progressPercent = document.getElementById('mpProgressPercent');
    const progressStatus = document.getElementById('mpProgressStatus');
    const confirmMultiBtn = document.getElementById('mpConfirmMultiBtn');
    const modeHint = document.getElementById('mpModeHint');

    let pickerState = {
        mode: 'single', // 'single' or 'multi'
        targetInputSelector: null,
        targetPreviewSelector: null,
        multiCallback: null,
        selectedItems: [],
    };

    window.openShivamMediaPicker = function (options) {
        pickerState = {
            mode: options.mode || 'single',
            targetInputSelector: options.input || null,
            targetPreviewSelector: options.preview || null,
            multiCallback: options.onMultiSelect || null,
            selectedItems: [],
        };

        if (options.defaultFolder) {
            uploadFolder.value = options.defaultFolder;
        }

        const isMulti = pickerState.mode === 'multi';
        confirmMultiBtn.classList.toggle('d-none', !isMulti);
        modeHint.textContent = isMulti
            ? 'Click one or more images, then click "Add Selected Images".'
            : 'Click any image to apply it immediately.';

        progressWrap.classList.add('d-none');
        uploadInput.value = '';
        loadMediaItems();
        window.jQuery(modal).modal('show');
    };

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-media-picker]');
        if (!trigger) return;
        e.preventDefault();
        window.openShivamMediaPicker({
            mode: trigger.dataset.mode || 'single',
            input: trigger.dataset.targetInput,
            preview: trigger.dataset.targetPreview,
            defaultFolder: trigger.dataset.folder || 'products',
        });
    });

    function loadMediaItems() {
        grid.innerHTML = '<div class="col-12 text-center py-5 text-muted"><i class="fas fa-spinner fa-spin mr-2"></i> Loading gallery...</div>';
        const params = new URLSearchParams({
            q: searchInput.value.trim(),
            folder: folderFilter.value,
        });
        fetch('{{ route('admin.media.list-json', [], false) }}?' + params.toString(), {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => renderGrid(data.items || []))
        .catch(() => {
            grid.innerHTML = '<div class="col-12 text-center py-4 text-danger">Could not load gallery items.</div>';
        });
    }

    function renderGrid(items) {
        if (!items.length) {
            grid.innerHTML = '<div class="col-12 text-center py-5 text-muted">No images found. Upload new images above!</div>';
            return;
        }

        grid.innerHTML = items.map(item => {
            const isSel = pickerState.selectedItems.some(s => s.file_path === item.file_path);
            return `
                <div class="col-4 col-sm-3 col-md-2 mb-3">
                    <div class="mp-card h-100 ${isSel ? 'selected' : ''}" data-path="${escapeHtml(item.file_path)}" data-url="${escapeHtml(item.url)}" data-title="${escapeHtml(item.title)}">
                        <div class="bg-light rounded d-flex align-items-center justify-content-center mb-1" style="height: 90px; overflow: hidden;">
                            <img src="${escapeHtml(item.url)}" alt="" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                        </div>
                        <div class="small font-weight-bold text-truncate">${escapeHtml(item.title)}</div>
                        <div class="text-muted" style="font-size: 10px;">${escapeHtml(item.folder)} &bull; ${escapeHtml(item.size)}</div>
                    </div>
                </div>
            `;
        }).join('');

        grid.querySelectorAll('.mp-card').forEach(card => {
            card.addEventListener('click', function () {
                const chosen = {
                    file_path: card.dataset.path,
                    url: card.dataset.url,
                    title: card.dataset.title,
                };

                if (pickerState.mode === 'single') {
                    applySingleSelection(chosen);
                } else {
                    const idx = pickerState.selectedItems.findIndex(i => i.file_path === chosen.file_path);
                    if (idx >= 0) {
                        pickerState.selectedItems.splice(idx, 1);
                        card.classList.remove('selected');
                    } else {
                        pickerState.selectedItems.push(chosen);
                        card.classList.add('selected');
                    }
                }
            });
        });
    }

    function applySingleSelection(chosen) {
        if (pickerState.targetInputSelector) {
            const input = document.querySelector(pickerState.targetInputSelector);
            if (input) input.value = chosen.file_path;
        }
        if (pickerState.targetPreviewSelector) {
            const preview = document.querySelector(pickerState.targetPreviewSelector);
            if (preview) {
                preview.src = chosen.url;
                preview.classList.remove('d-none');
            }
        }
        window.jQuery(modal).modal('hide');
    }

    confirmMultiBtn.addEventListener('click', function () {
        if (typeof pickerState.multiCallback === 'function' && pickerState.selectedItems.length > 0) {
            pickerState.multiCallback(pickerState.selectedItems);
        }
        window.jQuery(modal).modal('hide');
    });

    document.getElementById('mpRefreshBtn').addEventListener('click', loadMediaItems);
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            loadMediaItems();
        }
    });

    // Real XHR Upload with Progress Bar inside Picker Modal
    uploadBtn.addEventListener('click', function () {
        if (!uploadInput.files || uploadInput.files.length === 0) {
            alert('Please choose at least one image file first.');
            return;
        }

        const formData = new FormData();
        formData.append('folder', uploadFolder.value);
        for (const f of uploadInput.files) {
            formData.append('files[]', f);
        }

        progressWrap.classList.remove('d-none');
        progressBar.style.width = '0%';
        progressBar.classList.remove('bg-success');
        progressBar.classList.add('bg-danger');
        progressPercent.textContent = '0%';
        progressStatus.textContent = 'Uploading ' + uploadInput.files.length + ' image(s)...';
        uploadBtn.disabled = true;

        const xhr = new XMLHttpRequest();
        xhr.open('POST', '{{ route('admin.media.upload', [], false) }}', true);
        xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);
        xhr.setRequestHeader('Accept', 'application/json');

        xhr.upload.addEventListener('progress', function (ev) {
            if (ev.lengthComputable) {
                const percent = Math.round((ev.loaded / ev.total) * 100);
                progressBar.style.width = percent + '%';
                progressPercent.textContent = percent + '%';
            }
        });

        xhr.onload = function () {
            uploadBtn.disabled = false;
            if (xhr.status >= 200 && xhr.status < 300) {
                const res = JSON.parse(xhr.responseText);
                const uploaded = res.items || [];
                progressBar.style.width = '100%';
                progressBar.classList.remove('bg-danger');
                progressBar.classList.add('bg-success');
                progressPercent.textContent = '100%';
                progressStatus.textContent = 'Upload complete!';
                uploadInput.value = '';

                if (pickerState.mode === 'single' && uploaded.length > 0) {
                    applySingleSelection(uploaded[0]);
                } else if (pickerState.mode === 'multi' && uploaded.length > 0) {
                    if (typeof pickerState.multiCallback === 'function') {
                        pickerState.multiCallback(uploaded);
                    }
                    window.jQuery(modal).modal('hide');
                } else {
                    loadMediaItems();
                }
            } else {
                let errMsg = 'Upload failed. Please verify file type/size (max 10MB).';
                try {
                    const errJson = JSON.parse(xhr.responseText);
                    if (errJson && errJson.message) {
                        errMsg = errJson.message;
                    }
                } catch (e) {}
                progressStatus.textContent = errMsg;
            }
        };

        xhr.onerror = function () {
            uploadBtn.disabled = false;
            progressStatus.textContent = 'Network error during upload.';
        };

        xhr.send(formData);
    });

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
});
</script>
