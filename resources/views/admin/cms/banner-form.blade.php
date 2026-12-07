@extends('layouts.admin')

@section('title', $banner->exists ? 'Edit Banner' : 'Add Banner')
@section('page_title', $banner->exists ? 'Edit Banner Slide' : 'Add Banner Slide')

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body">
            <form action="{{ $banner->exists ? route('admin.cms.banners.update', $banner) : route('admin.cms.banners.store') }}" method="POST" enctype="multipart/form-data" class="row">
                @csrf
                @if($banner->exists) @method('PUT') @endif

                @php
                    $defaultTarget = $banner->price_group_id
                        ? 'collection:' . $banner->price_group_id
                        : (($banner->placement ?? 'homepage') === 'explore_products' ? 'explore_products' : 'homepage');
                    $selectedTarget = old('target_placement', $defaultTarget);
                @endphp
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Target Page / Collection</label>
                    <select name="target_placement" class="form-control">
                        <option value="homepage" {{ $selectedTarget === 'homepage' ? 'selected' : '' }}>
                            Homepage Hero (Main Slider)
                        </option>
                        <option value="explore_products" {{ $selectedTarget === 'explore_products' ? 'selected' : '' }}>
                            Explore Products Page (/explore-products Top Slider)
                        </option>
                        @foreach($priceGroups ?? [] as $pg)
                            <option value="collection:{{ $pg->id }}" {{ $selectedTarget === ('collection:' . $pg->id) ? 'selected' : '' }}>
                                Collection: {{ $pg->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label class="small font-weight-bold">Eyebrow Label</label>
                    <input type="text" name="eyebrow" class="form-control" value="{{ old('eyebrow', $banner->eyebrow) }}" placeholder="MOBILE ACCESSORIES">
                </div>
                <div class="col-md-3 form-group">
                    <label class="small font-weight-bold">Headline Title *</label>
                    <input type="text" name="title" class="form-control" required value="{{ old('title', $banner->title) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label class="small font-weight-bold">Sort Order *</label>
                    <input type="number" min="0" name="sort_order" class="form-control" required value="{{ old('sort_order', $banner->sort_order ?? 1) }}">
                </div>
                <div class="col-12 form-group">
                    <label class="small font-weight-bold">Subtitle</label>
                    <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $banner->subtitle) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">CTA Button Text</label>
                    <input type="text" name="cta_text" class="form-control" value="{{ old('cta_text', $banner->cta_text) }}" placeholder="Explore Products">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">CTA Link</label>
                    <input type="text" name="cta_link" class="form-control" value="{{ old('cta_link', $banner->cta_link) }}" placeholder="/products">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Banner Image</label>
                    <input type="hidden" id="bannerSelectedImage" name="selected_image" value="{{ old('selected_image', $banner->image) }}">
                    <div class="mb-2">
                        <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" data-media-picker="1" data-mode="single" data-folder="banners" data-target-input="#bannerSelectedImage" data-target-preview="#bannerImgPreview">
                            <i class="fas fa-images mr-1"></i> Choose or Upload
                        </button>
                    </div>
                    <input type="file" name="image" class="form-control-file" accept="image/*">
                    @if($banner->image)
                        <div class="mt-2"><img src="{{ $banner->image_url }}" alt="" style="height: 60px;"></div>
                    @endif
                    <div class="mt-2">
                        <img id="bannerImgPreview" src="{{ $banner->image ? $banner->image_url : '' }}" alt="" class="{{ $banner->image ? '' : 'd-none' }}" style="height: 64px; border-radius: 6px;">
                    </div>
                </div>

                <div class="col-12 form-group">
                    <label class="small font-weight-bold">4 Trust Highlights (Icon class + Label)</label>
                    <div class="row">
                        @php $pills = old('highlights_labels') ? collect(old('highlights_labels'))->map(fn($l, $i) => ['icon' => old('highlights_icons')[$i] ?? 'fa-check', 'label' => $l])->all() : ($banner->highlights ?? []); @endphp
                        @for($i = 0; $i < 4; $i++)
                            <div class="col-md-3 mb-2">
                                <input type="text" name="highlights_icons[]" class="form-control form-control-sm mb-1" value="{{ $pills[$i]['icon'] ?? 'fa-check-circle' }}" placeholder="fa-shield-alt">
                                <input type="text" name="highlights_labels[]" class="form-control form-control-sm" value="{{ $pills[$i]['label'] ?? '' }}" placeholder="Highlight {{ $i + 1 }}">
                            </div>
                        @endfor
                    </div>
                </div>

                <div class="col-12 form-group">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="banner_active" name="is_active" value="1" {{ old('is_active', $banner->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label font-weight-bold" for="banner_active">Active Slide</label>
                    </div>
                </div>

                <div class="col-12 border-top pt-3">
                    <button type="submit" class="btn btn-shivam px-4">Save Banner</button>
                    <a href="{{ route('admin.cms.banners') }}" class="btn btn-light border ml-2">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
