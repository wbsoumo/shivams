@extends('layouts.admin')

@section('title', $banner->exists ? 'Edit Banner' : 'Add Banner')
@section('page_title', $banner->exists ? 'Edit Hero Banner' : 'Add Hero Banner')
@section('page_subtitle', 'Configure slide copy, 4 trust highlights, CTA link & hero graphic')

@section('page_actions')
    <a href="{{ route('admin.cms.banners') }}" class="btn btn-sm btn-light border"><i class="fas fa-arrow-left"></i> Back to Banners</a>
@endsection

@section('content')
    <form action="{{ $banner->exists ? route('admin.cms.banners.update', $banner) : route('admin.cms.banners.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($banner->exists) @method('PUT') @endif

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-heading text-danger"></i> Slide Content &amp; CTA</h3></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-5 form-group">
                                <label>Eyebrow Label</label>
                                <input type="text" name="eyebrow" class="form-control" value="{{ old('eyebrow', $banner->eyebrow) }}" placeholder="MOBILE ACCESSORIES">
                            </div>
                            <div class="col-md-7 form-group">
                                <label>Headline Title *</label>
                                <input type="text" name="title" class="form-control" required value="{{ old('title', $banner->title) }}">
                            </div>
                            <div class="col-12 form-group">
                                <label>Subtitle</label>
                                <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $banner->subtitle) }}">
                            </div>
                            <div class="col-md-6 form-group mb-md-0">
                                <label>CTA Button Text</label>
                                <input type="text" name="cta_text" class="form-control" value="{{ old('cta_text', $banner->cta_text) }}" placeholder="Explore Products">
                            </div>
                            <div class="col-md-6 form-group mb-0">
                                <label>CTA Link</label>
                                <input type="text" name="cta_link" class="form-control" value="{{ old('cta_link', $banner->cta_link) }}" placeholder="/products">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-award text-danger"></i> 4 Hero Trust Highlights</h3></div>
                    <div class="card-body">
                        @php $pills = old('highlights_labels') ? collect(old('highlights_labels'))->map(fn($l, $i) => ['icon' => old('highlights_icons')[$i] ?? 'fa-check', 'label' => $l])->all() : ($banner->highlights ?? []); @endphp
                        <div class="row">
                            @for($i = 0; $i < 4; $i++)
                                <div class="col-md-6 form-group mb-md-2">
                                    <label>Highlight #{{ $i + 1 }} (Icon &amp; Label)</label>
                                    <div class="input-group">
                                        <input type="text" name="highlights_icons[]" class="form-control" style="max-width: 145px;" value="{{ $pills[$i]['icon'] ?? 'fa-check-circle' }}" placeholder="fa-shield-alt">
                                        <input type="text" name="highlights_labels[]" class="form-control" value="{{ $pills[$i]['label'] ?? '' }}" placeholder="Label {{ $i + 1 }}">
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-image text-danger"></i> Slide Image &amp; Order</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Sort Order *</label>
                            <input type="number" min="0" name="sort_order" class="form-control tabular-nums" required value="{{ old('sort_order', $banner->sort_order ?? 1) }}">
                        </div>

                        <div class="custom-control custom-switch mb-3">
                            <input class="custom-control-input" type="checkbox" id="banner_active" name="is_active" value="1" {{ old('is_active', $banner->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="banner_active">Active Slide</label>
                        </div>

                        <input type="hidden" id="bannerSelectedImage" name="selected_image" value="{{ old('selected_image', $banner->image) }}">
                        <div class="text-center p-2 mb-2 rounded bg-light border">
                            <img id="bannerImgPreview" src="{{ $banner->image ? $banner->image_url : asset('uploads/placeholders/hero-banner.svg') }}" alt="" style="max-height: 140px; max-width: 100%; border-radius: 8px; object-fit: contain;">
                        </div>

                        <button type="button" class="btn btn-sm btn-shivam btn-block mb-2" data-media-picker="1" data-mode="single" data-folder="banners" data-target-input="#bannerSelectedImage" data-target-preview="#bannerImgPreview">
                            <i class="fas fa-images"></i> Choose or Upload Image
                        </button>

                        <div class="shv-upload-box">
                            <label class="small font-weight-bold mb-1">Or direct upload:</label>
                            <input type="file" name="image" class="form-control-file" accept="image/*">
                        </div>

                        <button type="submit" class="btn btn-shivam btn-block mt-3 py-2 font-weight-bold" style="height: 42px;">
                            <i class="fas fa-save mr-1"></i> Save Banner
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
