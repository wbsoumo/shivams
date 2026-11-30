@extends('layouts.admin')

@section('title', $reel->exists ? 'Edit Reel' : 'Add Reel')
@section('page_title', $reel->exists ? 'Edit Reel: '.$reel->title : 'Add New Reel')
@section('page_subtitle', 'Add Instagram Reels, YouTube Shorts, or uploaded MP4 product demos')

@section('page_actions')
    <a href="{{ route('admin.reels.index') }}" class="btn btn-sm btn-light border"><i class="fas fa-arrow-left"></i> Back to Reels</a>
@endsection

@section('content')
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3"><ul class="mb-0 pl-3 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form action="{{ $reel->exists ? route('admin.reels.update', $reel) : route('admin.reels.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($reel->exists) @method('PUT') @endif

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-video text-danger"></i> Reel Video Details</h3></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8 form-group">
                                <label>Reel Title *</label>
                                <input type="text" name="title" class="form-control" required value="{{ old('title', $reel->title) }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Video Source Type *</label>
                                <select name="video_type" class="form-control" required>
                                    <option value="instagram" {{ old('video_type', $reel->video_type) === 'instagram' ? 'selected' : '' }}>Instagram Reel Link</option>
                                    <option value="youtube" {{ old('video_type', $reel->video_type) === 'youtube' ? 'selected' : '' }}>YouTube / Shorts Link</option>
                                    <option value="upload" {{ old('video_type', $reel->video_type) === 'upload' ? 'selected' : '' }}>Upload Video File (MP4)</option>
                                    <option value="mp4_url" {{ old('video_type', $reel->video_type) === 'mp4_url' ? 'selected' : '' }}>Direct MP4 URL</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Caption / Short Subtitle</label>
                                <input type="text" name="caption" class="form-control" value="{{ old('caption', $reel->caption) }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Tagged Product (Optional)</label>
                                <select name="product_id" class="form-control">
                                    <option value="">-- None --</option>
                                    @foreach($products as $prod)
                                        <option value="{{ $prod->id }}" {{ old('product_id', $reel->product_id) == $prod->id ? 'selected' : '' }}>{{ $prod->sku }} — {{ $prod->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 form-group">
                                <label>Video URL (Instagram / YouTube / MP4 Link)</label>
                                <input type="url" name="video_url" class="form-control" value="{{ old('video_url', $reel->video_url) }}" placeholder="https://www.instagram.com/reel/...">
                            </div>
                            <div class="col-12 form-group mb-0">
                                <label>Or Upload Video File (MP4 / WebM / MOV, max 50MB)</label>
                                <div class="shv-upload-box">
                                    <input type="file" name="video_file" class="form-control-file" accept="video/mp4,video/webm,video/quicktime">
                                    @if($reel->video_file)
                                        <div class="small text-success mt-2 font-weight-bold">Current file: {{ $reel->video_file }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-image text-danger"></i> Thumbnail &amp; Visibility</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Sort Order *</label>
                            <input type="number" min="0" name="sort_order" class="form-control tabular-nums" required value="{{ old('sort_order', $reel->sort_order ?? 0) }}">
                        </div>

                        <div class="custom-control custom-switch mb-3">
                            <input class="custom-control-input" type="checkbox" id="reel_active" name="is_active" value="1" {{ old('is_active', $reel->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="reel_active">Active on Homepage</label>
                        </div>

                        <input type="hidden" id="reelSelectedThumb" name="selected_thumbnail" value="{{ old('selected_thumbnail', $reel->thumbnail) }}">
                        <div class="text-center p-2 mb-2 rounded bg-light border">
                            <img id="reelThumbPreview" src="{{ $reel->thumbnail ? $reel->thumbnail_url : asset('uploads/placeholders/reel-default.svg') }}" alt="" style="max-height: 150px; border-radius: 8px; object-fit: cover;">
                        </div>

                        <button type="button" class="btn btn-sm btn-shivam btn-block mb-2" data-media-picker="1" data-mode="single" data-folder="reels" data-target-input="#reelSelectedThumb" data-target-preview="#reelThumbPreview">
                            <i class="fas fa-images"></i> Choose or Upload Thumbnail
                        </button>

                        <div class="shv-upload-box">
                            <label class="small font-weight-bold mb-1">Or direct upload:</label>
                            <input type="file" name="thumbnail" class="form-control-file" accept="image/*">
                        </div>

                        <button type="submit" class="btn btn-shivam btn-block mt-3 py-2 font-weight-bold" style="height: 42px;">
                            <i class="fas fa-save mr-1"></i> Save Reel
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
