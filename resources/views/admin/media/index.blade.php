@extends('layouts.admin')

@section('title', 'Media Gallery')
@section('page_title', 'Media & Product Gallery Library')

@section('content')
    <!-- Upload Card with Real Progress Bar -->
    <div class="card card-shivam shadow-sm mb-4">
        <div class="card-header bg-white">
            <h3 class="card-title font-weight-bold"><i class="fas fa-cloud-upload-alt text-danger mr-1"></i> Upload Images to Gallery</h3>
        </div>
        <div class="card-body">
            <form id="galleryPageUploadForm" enctype="multipart/form-data">
                <div class="row align-items-end">
                    <div class="col-md-3 form-group mb-md-0">
                        <label class="small font-weight-bold">Target Folder</label>
                        <select id="galleryUploadFolder" name="folder" class="form-control form-control-sm">
                            <option value="products">Products</option>
                            <option value="gallery">General Gallery</option>
                            <option value="categories">Categories</option>
                            <option value="banners">Hero &amp; Promo Banners</option>
                            <option value="reels">Reels Thumbnails</option>
                            <option value="settings">Branding / Logo</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group mb-md-0">
                        <label class="small font-weight-bold">Choose Image(s) (JPG, PNG, WEBP, SVG — max 5MB each)</label>
                        <input type="file" id="galleryUploadFiles" name="files[]" class="form-control-file" accept="image/*" multiple required>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" id="galleryUploadBtn" class="btn btn-shivam btn-sm btn-block font-weight-bold">
                            <i class="fas fa-upload mr-1"></i> Upload Selected
                        </button>
                    </div>
                </div>

                <!-- Upload Progress Bar -->
                <div id="galleryProgressWrap" class="mt-3 d-none">
                    <div class="d-flex justify-content-between small mb-1">
                        <span id="galleryProgressStatus" class="font-weight-bold text-dark">Uploading...</span>
                        <span id="galleryProgressPercent" class="font-weight-bold text-danger">0%</span>
                    </div>
                    <div class="progress" style="height: 14px; border-radius: 999px;">
                        <div id="galleryProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-danger" role="progressbar" style="width: 0%;"></div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Filter & Gallery Grid -->
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('admin.media.index') }}" class="row align-items-center">
                <div class="col-md-5 mb-2 mb-md-0">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search image title or filename...">
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <select name="folder" class="form-control form-control-sm">
                        <option value="all">All Folders</option>
                        @foreach($folders as $folder)
                            <option value="{{ $folder }}" {{ request('folder') === $folder ? 'selected' : '' }}>{{ ucfirst($folder) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    <a href="{{ route('admin.media.index') }}" class="btn btn-sm btn-light border">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-body">
            @if($items->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-images fa-3x mb-2"></i>
                    <p class="mb-0">No images found in this folder.</p>
                </div>
            @else
                <div class="row">
                    @foreach($items as $item)
                        <div class="col-6 col-sm-4 col-md-3 col-lg-2 mb-3">
                            <div class="border rounded p-2 h-100 d-flex flex-column bg-white shadow-sm">
                                <div class="d-flex align-items-center justify-content-center bg-light rounded mb-2" style="height: 110px; overflow: hidden;">
                                    <img src="{{ $item->url }}" alt="{{ $item->title }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                </div>
                                <div class="small font-weight-bold text-truncate" title="{{ $item->title }}">{{ $item->title }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ ucfirst($item->folder) }} &bull; {{ $item->formatted_size }}</div>
                                <div class="mt-auto pt-2 d-flex justify-content-between align-items-center">
                                    <button type="button" class="btn btn-xs btn-outline-secondary copy-path-btn" data-path="{{ $item->file_path }}" title="Copy relative path">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                    <form action="{{ route('admin.media.destroy', $item) }}" method="POST" onsubmit="return confirm('Delete this image from gallery?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if($items->hasPages())
            <div class="card-footer bg-white d-flex justify-content-end">{{ $items->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
document.getElementById('galleryPageUploadForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const fileInput = document.getElementById('galleryUploadFiles');
    if (!fileInput.files || fileInput.files.length === 0) return;

    const formData = new FormData();
    formData.append('folder', document.getElementById('galleryUploadFolder').value);
    for (const f of fileInput.files) {
        formData.append('files[]', f);
    }

    const wrap = document.getElementById('galleryProgressWrap');
    const bar = document.getElementById('galleryProgressBar');
    const pct = document.getElementById('galleryProgressPercent');
    const status = document.getElementById('galleryProgressStatus');
    const btn = document.getElementById('galleryUploadBtn');

    wrap.classList.remove('d-none');
    bar.style.width = '0%';
    bar.classList.remove('bg-success', 'bg-danger');
    bar.classList.add('bg-danger');
    pct.textContent = '0%';
    status.textContent = 'Uploading ' + fileInput.files.length + ' file(s)...';
    btn.disabled = true;

    const xhr = new XMLHttpRequest();
    xhr.open('POST', '{{ route('admin.media.upload') }}', true);
    xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);
    xhr.setRequestHeader('Accept', 'application/json');

    xhr.upload.addEventListener('progress', function (ev) {
        if (ev.lengthComputable) {
            const percent = Math.round((ev.loaded / ev.total) * 100);
            bar.style.width = percent + '%';
            pct.textContent = percent + '%';
        }
    });

    xhr.onload = function () {
        btn.disabled = false;
        if (xhr.status >= 200 && xhr.status < 300) {
            bar.style.width = '100%';
            bar.classList.remove('bg-danger');
            bar.classList.add('bg-success');
            pct.textContent = '100%';
            status.textContent = 'Upload complete! Refreshing gallery...';
            setTimeout(() => window.location.reload(), 500);
        } else {
            status.textContent = 'Upload failed. Check file size/type and try again.';
        }
    };

    xhr.onerror = function () {
        btn.disabled = false;
        status.textContent = 'Network error while uploading.';
    };

    xhr.send(formData);
});

document.querySelectorAll('.copy-path-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        navigator.clipboard?.writeText(btn.dataset.path);
        btn.innerHTML = '<i class="fas fa-check text-success"></i>';
        setTimeout(() => btn.innerHTML = '<i class="fas fa-copy"></i>', 1200);
    });
});
</script>
@endpush
