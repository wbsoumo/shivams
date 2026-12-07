@extends('layouts.admin')

@section('title', 'Hero & Collection Banners')
@section('page_title', 'Hero & Collection Banners')

@section('page_actions')
    <a href="{{ route('admin.cms.banners.create') }}" class="btn btn-sm btn-shivam"><i class="fas fa-plus mr-1"></i> Add Banner Slide</a>
@endsection

@section('content')
    <div class="card card-shivam shadow-sm mb-4">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-ruler-combined text-danger mr-1"></i> Banner Size Controls (Mobile / Tablet / Desktop)</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.cms.banners.sizes') }}" method="POST">
                @csrf
                <div class="row">
                    <div class="col-lg-6 mb-3 mb-lg-0">
                        <div class="p-3 rounded border bg-light h-100">
                            <div class="font-weight-bold small text-uppercase text-danger mb-2">
                                <i class="fas fa-home mr-1"></i> Homepage Hero Banner Height (px)
                            </div>
                            <div class="row">
                                <div class="col-4 form-group mb-0">
                                    <label class="small font-weight-bold">Mobile</label>
                                    <input type="number" name="hero_banner_height_mobile" min="100" max="900" class="form-control form-control-sm tabular-nums" required value="{{ old('hero_banner_height_mobile', $settings['hero_banner_height_mobile'] ?? '180') }}">
                                    <small class="text-muted">&lt; 768px</small>
                                </div>
                                <div class="col-4 form-group mb-0">
                                    <label class="small font-weight-bold">Tablet</label>
                                    <input type="number" name="hero_banner_height_tablet" min="150" max="900" class="form-control form-control-sm tabular-nums" required value="{{ old('hero_banner_height_tablet', $settings['hero_banner_height_tablet'] ?? '340') }}">
                                    <small class="text-muted">768–991px</small>
                                </div>
                                <div class="col-4 form-group mb-0">
                                    <label class="small font-weight-bold">Desktop</label>
                                    <input type="number" name="hero_banner_height_desktop" min="180" max="900" class="form-control form-control-sm tabular-nums" required value="{{ old('hero_banner_height_desktop', $settings['hero_banner_height_desktop'] ?? '460') }}">
                                    <small class="text-muted">&ge; 992px</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="p-3 rounded border bg-light h-100">
                            <div class="font-weight-bold small text-uppercase text-danger mb-2">
                                <i class="fas fa-images mr-1"></i> Catalogue / Collection Banner Height (px)
                            </div>
                            <div class="row">
                                <div class="col-4 form-group mb-0">
                                    <label class="small font-weight-bold">Mobile</label>
                                    <input type="number" name="collection_banner_height_mobile" min="100" max="900" class="form-control form-control-sm tabular-nums" required value="{{ old('collection_banner_height_mobile', $settings['collection_banner_height_mobile'] ?? '140') }}">
                                    <small class="text-muted">&lt; 768px</small>
                                </div>
                                <div class="col-4 form-group mb-0">
                                    <label class="small font-weight-bold">Tablet</label>
                                    <input type="number" name="collection_banner_height_tablet" min="120" max="900" class="form-control form-control-sm tabular-nums" required value="{{ old('collection_banner_height_tablet', $settings['collection_banner_height_tablet'] ?? '260') }}">
                                    <small class="text-muted">768–991px</small>
                                </div>
                                <div class="col-4 form-group mb-0">
                                    <label class="small font-weight-bold">Desktop</label>
                                    <input type="number" name="collection_banner_height_desktop" min="150" max="900" class="form-control form-control-sm tabular-nums" required value="{{ old('collection_banner_height_desktop', $settings['collection_banner_height_desktop'] ?? '360') }}">
                                    <small class="text-muted">&ge; 992px</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-3 text-right">
                    <button type="submit" class="btn btn-sm btn-shivam px-4">
                        <i class="fas fa-save mr-1"></i> Save Banner Sizes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-shivam shadow-sm">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover mb-0 small">
                <thead class="bg-light">
                    <tr>
                        <th>Order</th>
                        <th>Placement</th>
                        <th>Preview</th>
                        <th>Title &amp; Subtitle</th>
                        <th>CTA</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($banners as $banner)
                        <tr>
                            <td>{{ $banner->sort_order }}</td>
                            <td>
                                @if($banner->priceGroup)
                                    <span class="badge badge-info px-2 py-1">{{ $banner->priceGroup->name }}</span>
                                @elseif(($banner->placement ?? 'homepage') === 'explore_products')
                                    <span class="badge badge-danger px-2 py-1">Explore Products Top Slider</span>
                                @else
                                    <span class="badge badge-dark px-2 py-1">Homepage Hero</span>
                                @endif
                            </td>
                            <td><img src="{{ $banner->image_url }}" alt="" style="height: 52px; border-radius: 6px;"></td>
                            <td>
                                <div class="text-muted small">{{ $banner->eyebrow }}</div>
                                <div class="font-weight-bold">{{ $banner->title }}</div>
                                <div class="text-muted">{{ $banner->subtitle }}</div>
                            </td>
                            <td>{{ $banner->cta_text }} &rarr; <code>{{ $banner->cta_link }}</code></td>
                            <td><span class="badge {{ $banner->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $banner->is_active ? 'Active' : 'Hidden' }}</span></td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.cms.banners.edit', $banner) }}" class="btn btn-xs btn-outline-primary">Edit</a>
                                <form action="{{ route('admin.cms.banners.destroy', $banner) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this banner?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-4 text-muted">No banners added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
