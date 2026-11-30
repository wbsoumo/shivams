@extends('layouts.admin')

@section('title', $reel->exists ? 'Edit Reel' : 'Add Reel')
@section('page_title', $reel->exists ? 'Edit Reel: '.$reel->title : 'Add New Reel')

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger small"><ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <form action="{{ $reel->exists ? route('admin.reels.update', $reel) : route('admin.reels.store') }}" method="POST" enctype="multipart/form-data" class="row">
                @csrf
                @if($reel->exists) @method('PUT') @endif

                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Reel Title *</label>
                    <input type="text" name="title" class="form-control" required value="{{ old('title', $reel->title) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="small font-weight-bold">Video Source Type *</label>
                    <select name="video_type" class="form-control" required>
                        <option value="instagram" {{ old('video_type', $reel->video_type) === 'instagram' ? 'selected' : '' }}>Instagram Reel Link</option>
                        <option value="youtube" {{ old('video_type', $reel->video_type) === 'youtube' ? 'selected' : '' }}>YouTube / Shorts Link</option>
                        <option value="upload" {{ old('video_type', $reel->video_type) === 'upload' ? 'selected' : '' }}>Upload Video File (MP4)</option>
                        <option value="mp4_url" {{ old('video_type', $reel->video_type) === 'mp4_url' ? 'selected' : '' }}>Direct MP4 URL</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="small font-weight-bold">Sort Order *</label>
                    <input type="number" min="0" name="sort_order" class="form-control" required value="{{ old('sort_order', $reel->sort_order ?? 0) }}">
                </div>

                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Caption / Short Subtitle</label>
                    <input type="text" name="caption" class="form-control" value="{{ old('caption', $reel->caption) }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Tagged Product (Optional)</label>
                    <select name="product_id" class="form-control">
                        <option value="">-- None --</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}" {{ old('product_id', $reel->product_id) == $prod->id ? 'selected' : '' }}>{{ $prod->sku }} — {{ $prod->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Video URL (Instagram / YouTube / MP4 Link)</label>
                    <input type="url" name="video_url" class="form-control" value="{{ old('video_url', $reel->video_url) }}" placeholder="https://www.instagram.com/reel/...">
                </div>
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Or Upload Video File (MP4/WebM, max 50MB)</label>
                    <input type="file" name="video_file" class="form-control-file" accept="video/mp4,video/webm,video/quicktime">
                    @if($reel->video_file)
                        <div class="small text-success mt-1">Uploaded: {{ $reel->video_file }}</div>
                    @endif
                </div>

                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Thumbnail Preview Image (9:16 recommended)</label>
                    <input type="hidden" id="reelSelectedThumb" name="selected_thumbnail" value="{{ old('selected_thumbnail', $reel->thumbnail) }}">
                    <div class="mb-2">
                        <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" data-media-picker="1" data-mode="single" data-folder="reels" data-target-input="#reelSelectedThumb" data-target-preview="#reelThumbPreview">
                            <i class="fas fa-images mr-1"></i> Choose or Upload Thumbnail
                        </button>
                    </div>
                    <input type="file" name="thumbnail" class="form-control-file" accept="image/*">
                    <div class="mt-2">
                        <img id="reelThumbPreview" src="{{ $reel->thumbnail ? $reel->thumbnail_url : '' }}" alt="" class="{{ $reel->thumbnail ? '' : 'd-none' }}" style="height: 80px; border-radius: 6px;">
                    </div>
                </div>
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold d-block">Visibility</label>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="reel_active" name="is_active" value="1" {{ old('is_active', $reel->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="reel_active">Active on Homepage Reels Section</label>
                    </div>
                </div>

                <div class="col-12 border-top pt-3">
                    <button type="submit" class="btn btn-shivam px-4">Save Reel</button>
                    <a href="{{ route('admin.reels.index') }}" class="btn btn-light border ml-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
