@extends('layouts.storefront')

@section('title', 'Shop by Category — ' . ($siteSettings['site_name'] ?? "Shivam's"))
@section('canonical_url', route('explore.categories'))

@section('content')
    <div class="shv-explore-shell">
        <!-- Top Crimson Curve Wave -->
        <svg class="shv-explore-top-wave" viewBox="0 0 1200 64" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,0 L1200,0 L1200,26 C920,62 620,10 290,48 C150,62 60,46 0,30 Z" fill="#EF233C" opacity="0.24" />
            <path d="M0,0 L1200,0 L1200,18 C900,50 610,2 280,38 C140,52 55,34 0,20 Z" fill="#DC2626" />
        </svg>

        <div class="shv-container shv-explore-container">
            @if(($exploreBanners ?? collect())->isNotEmpty())
                <!-- Explore Products Top Slider Banner (Managed from Admin -> Hero & Collection Banners) -->
                <div class="shv-col-slider-wrap mb-4" data-shv-slider>
                    <div class="shv-col-slider-card">
                        <div class="shv-hero-track" data-shv-slider-track>
                            @foreach($exploreBanners as $idx => $banner)
                                <div class="shv-hero-slide {{ $idx === 0 ? 'active' : '' }}" data-shv-slider-slide>
                                    @if(!empty($banner->cta_link))
                                        <a href="{{ $banner->cta_link }}" class="d-block w-100">
                                            <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="shv-col-slide-img">
                                        </a>
                                    @else
                                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="shv-col-slide-img">
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if($exploreBanners->count() > 1)
                        <div class="shv-carousel-dots" data-shv-slider-dots>
                            @foreach($exploreBanners as $idx => $banner)
                                <button type="button" class="shv-carousel-dot {{ $idx === 0 ? 'active' : '' }}" aria-label="Slide {{ $idx + 1 }}">
                                    <span class="shv-carousel-dot-fill"></span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <!-- Centered Pill Heading With Accent Rays -->
            <div class="shv-explore-heading-row">
                <span class="shv-explore-rays is-left" aria-hidden="true"></span>
                <h1 class="shv-explore-heading-pill mb-0">
                    <span class="shv-explore-heading-icon" aria-hidden="true">
                        <i class="fas fa-th-large"></i>
                    </span>
                    <span>Shop by Category</span>
                </h1>
                <span class="shv-explore-rays is-right" aria-hidden="true"></span>
            </div>

            @if($categories->isEmpty())
                <div class="text-center py-5 bg-white rounded border">
                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                    <h5>No categories available yet</h5>
                    <a href="{{ route('products.index') }}" class="shv-btn-red mt-2">View All Products</a>
                </div>
            @else
                <div class="shv-explore-cat-grid">
                    @foreach($categories as $category)
                        <a href="{{ route('categories.show', $category->slug) }}" class="shv-explore-cat-card">
                            <div class="shv-explore-cat-media">
                                <img src="{{ $category->image_url }}" alt="{{ $category->name }}" loading="lazy">
                            </div>
                            <div class="shv-explore-cat-pill">
                                <span>{{ $category->name }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Bottom Crimson Curve Wave -->
        <svg class="shv-explore-bottom-wave" viewBox="0 0 1200 56" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,34 C290,4 690,52 1200,14 L1200,56 L0,56 Z" fill="#EF233C" opacity="0.22" />
            <path d="M0,42 C320,16 740,54 1200,22 L1200,56 L0,56 Z" fill="#DC2626" />
        </svg>
    </div>
@endsection
