@extends('layouts.storefront')

@section('title', ($siteSettings['site_name'] ?? "Shivam's").' — Mobile Accessories Wholesale & Retail Ordering')

@section('content')
    @foreach($sections as $sectionKey => $section)
        @if($sectionKey === 'hero_banner' && $banners->isNotEmpty())
            <!-- 1. Homepage Promotional Banner -->
            <section class="shv-hero-section">
                <div class="shv-container">
                    @foreach($banners as $idx => $banner)
                        <div class="shv-hero-slide {{ $idx === 0 ? 'active' : '' }}">
                            <div class="shv-hero-grid">
                                <div>
                                    @if($banner->eyebrow)
                                        <div class="shv-hero-eyebrow">{{ $banner->eyebrow }}</div>
                                    @endif
                                    <h1 class="shv-hero-title">{{ $banner->title }}</h1>
                                    @if($banner->subtitle)
                                        <p class="shv-hero-subtitle">{{ $banner->subtitle }}</p>
                                    @endif

                                    @if(!empty($banner->highlights) && is_array($banner->highlights))
                                        <div class="shv-hero-highlights">
                                            @foreach($banner->highlights as $pill)
                                                <div class="shv-hero-pill">
                                                    <div class="shv-hero-pill-icon">
                                                        <i class="fas {{ $pill['icon'] ?? 'fa-check' }}"></i>
                                                    </div>
                                                    <span>{{ $pill['label'] ?? '' }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="d-flex flex-wrap align-items-center" style="gap: 12px;">
                                        <a href="{{ route('order.categories') }}" class="shv-btn-red px-4 py-3" style="font-size: 15px;">
                                            <i class="fas fa-shopping-bag"></i> ORDER NOW <i class="fas fa-arrow-right"></i>
                                        </a>
                                        @if($banner->cta_text)
                                            <a href="{{ $banner->cta_link ?: route('products.index') }}" class="shv-btn-outline">
                                                {{ $banner->cta_text }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                <div class="shv-hero-media">
                                    <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}">
                                </div>
                            </div>
                        </div>
                    @endforeach

                    @if($banners->count() > 1)
                        <div class="shv-carousel-dots pb-3">
                            @foreach($banners as $idx => $banner)
                                <button type="button" class="shv-carousel-dot {{ $idx === 0 ? 'active' : '' }}" aria-label="Slide {{ $idx + 1 }}"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

        @elseif($sectionKey === 'order_cta')
            @php $c = $section->content ?? []; @endphp
            <section class="shv-container my-3">
                <a href="{{ route('order.categories') }}" class="shv-order-cta-bar">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="shv-order-cta-divider"></span>
                    <span>ORDER NOW &mdash; Select Category (Accessories / Schemes / Battery)</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
            </section>

        @elseif($sectionKey === 'retailer_banner')
            @php
                $c = $section->content ?? [];
                $shopImg = ! empty($c['image']) ? asset(ltrim($c['image'], '/')) : asset('uploads/seed/retailer-shop.svg');
                $waNumber = preg_replace('/[^0-9]/', '', (string) ($siteSettings['whatsapp_number'] ?? '918987017699'));
                $waLink = 'https://wa.me/'.$waNumber.'?text='.urlencode("Hello Shivam's Team, I am a Retailer/Wholesaler looking for bulk deals & support.");
            @endphp
            <section id="retailer-wholesale" class="shv-container my-4">
                <div class="shv-retailer-card">
                    <div class="shv-retailer-media">
                        <img src="{{ $shopImg }}" alt="Shivam's Retailer & Wholesaler">
                    </div>
                    <div>
                        <h2 class="shv-retailer-title">
                            {{ $c['prefix_text'] ?? 'Are You a' }}<br>
                            <span class="red">{{ $c['highlight_one'] ?? 'Retailer' }}</span>
                            {{ $c['middle_text'] ?? 'or' }}
                            <span class="red">{{ $c['highlight_two'] ?? 'Wholesaler?' }}</span>
                        </h2>
                        <p class="text-muted mb-3">Get Best Prices, Bulk Deals &amp; Dedicated Business Support.</p>
                        <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                            <a href="{{ $c['button_link'] ?? '#wholesale-inquiry' }}" class="shv-btn-red">
                                <i class="far fa-handshake"></i> CONTACT NOW <i class="fas fa-arrow-right"></i>
                            </a>
                            @if(!empty($waNumber))
                                <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill px-4 py-2 font-weight-bold" style="font-size: 14px;">
                                    <i class="fab fa-whatsapp mr-1"></i> WhatsApp Enquiry
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

        @elseif($sectionKey === 'categories' && $categories->isNotEmpty())
            @php $c = $section->content ?? []; @endphp
            <section class="shv-container my-5">
                <div class="shv-section-heading">
                    <h2>{{ $section->title ?: 'Shop by Category' }}</h2>
                </div>
                <div class="shv-category-grid">
                    @foreach($categories as $category)
                        <a href="{{ route('categories.show', $category->slug) }}" class="shv-category-card">
                            <div class="shv-category-thumb">
                                <img src="{{ $category->image_url }}" alt="{{ $category->name }}" loading="lazy">
                            </div>
                            <div class="shv-category-name">{{ $category->name }}</div>
                        </a>
                    @endforeach

                    @if(($c['show_all_card'] ?? true))
                        <a href="{{ route('order.categories') }}" class="shv-category-card">
                            <div class="shv-category-thumb" style="background: #FDF1F2; border-color: #F4C7CB;">
                                <div class="d-grid" style="display: grid; grid-template-columns: repeat(2, 22px); gap: 8px;">
                                    <span style="width:22px;height:22px;border:3px solid var(--shv-red);border-radius:6px;display:block;"></span>
                                    <span style="width:22px;height:22px;border:3px solid var(--shv-red);border-radius:6px;display:block;"></span>
                                    <span style="width:22px;height:22px;border:3px solid var(--shv-red);border-radius:6px;display:block;"></span>
                                    <span style="width:22px;height:22px;border:3px solid var(--shv-red);border-radius:6px;display:block;"></span>
                                </div>
                            </div>
                            <div class="shv-category-name">{{ $c['all_card_label'] ?? 'All Products' }}</div>
                        </a>
                    @endif
                </div>
            </section>

        @elseif($sectionKey === 'new_launches')
            @php
                $c = $section->content ?? [];
                $launchImg = ! empty($c['image']) ? asset(ltrim($c['image'], '/')) : asset('uploads/seed/new-launch-cables.svg');
            @endphp
            <section class="shv-container my-4">
                <div class="shv-new-launches-banner">
                    <div>
                        <h2 class="shv-new-launches-title">
                            <span class="gold">{{ $c['highlight_word'] ?? 'New' }}</span> {{ $c['rest_title'] ?? 'Launches' }}
                        </h2>
                        <p class="mb-2" style="color: #E5E7EB; max-width: 420px;">
                            {{ $c['description'] ?? 'Explore Our Latest & Most Innovative Products.' }}
                        </p>
                        <a href="{{ $c['button_link'] ?? route('products.index', ['new_launches' => 1]) }}" class="shv-new-launches-btn">
                            {{ $c['button_text'] ?? 'View All New Launches' }} <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="text-center">
                        <img src="{{ $launchImg }}" alt="New Launches" style="max-width: 320px; width: 100%; height: auto; border-radius: 12px;">
                    </div>
                </div>
            </section>

        @elseif($sectionKey === 'featured_products')
            <!-- 5. Section-by-Section Homepage Product Listing -->
            @foreach($productSections as $pSec)
                @if($pSec['products']->isNotEmpty())
                    <section id="section-{{ $pSec['key'] }}" class="shv-container my-5">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom" style="gap: 10px; border-color: #F3D5D8 !important;">
                            <div class="d-flex align-items-center" style="gap: 10px;">
                                <span style="width: 5px; height: 28px; background: var(--shv-red); border-radius: 4px; display: inline-block;"></span>
                                <div>
                                    <h2 class="h5 font-weight-bold mb-0" style="letter-spacing: 0.03em;">{{ $pSec['title'] }}</h2>
                                    <p class="small text-muted mb-0">{{ $pSec['subtitle'] }}</p>
                                </div>
                            </div>
                            <a href="{{ $pSec['link'] }}" class="shv-btn-outline py-1 px-3" style="font-size: 12px;">
                                View All <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>

                        <div class="shv-product-grid">
                            @foreach($pSec['products']->take(8) as $product)
                                @include('storefront.partials.product-card', ['product' => $product])
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach

        @elseif($sectionKey === 'reels' && $reels->isNotEmpty())
            <section id="reels" class="shv-container my-5">
                <div class="shv-section-heading">
                    <h2>{{ $section->title ?: 'Product Reels' }}</h2>
                </div>
                @if($section->subtitle)
                    <p class="text-center text-muted small mb-4">{{ $section->subtitle }}</p>
                @endif

                <div class="shv-reels-track">
                    @foreach($reels as $reel)
                        <div
                            class="shv-reel-card"
                            data-reel-trigger="1"
                            data-video-type="{{ $reel->video_type }}"
                            data-video-source="{{ $reel->playable_source }}"
                            data-video-original="{{ $reel->video_url }}"
                            data-reel-title="{{ $reel->title }}"
                            data-reel-caption="{{ $reel->caption }}"
                        >
                            <img src="{{ $reel->thumbnail_url }}" alt="{{ $reel->title }}" loading="lazy">
                            <div class="shv-reel-overlay">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge badge-danger px-2 py-1" style="background: rgba(217,30,42,0.9);">
                                        <i class="fab fa-instagram mr-1"></i> Reel
                                    </span>
                                    @if($reel->product)
                                        <span class="badge badge-dark" style="background: rgba(17,24,39,0.75);">{{ $reel->product->sku }}</span>
                                    @endif
                                </div>
                                <div class="shv-reel-play"><i class="fas fa-play ml-1"></i></div>
                                <div>
                                    <div class="font-weight-bold" style="font-size: 14px; line-height: 1.3;">{{ $reel->title }}</div>
                                    @if($reel->caption)
                                        <div class="small" style="color: #E5E7EB; font-size: 12px;">{{ \Illuminate\Support\Str::limit($reel->caption, 55) }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

        @elseif($sectionKey === 'benefits')
            @php $items = $section->content['items'] ?? []; @endphp
            @if(!empty($items))
                <section class="shv-container my-5">
                    <div class="shv-benefits-grid">
                        @foreach($items as $item)
                            <div class="shv-benefit-item">
                                <i class="fas {{ $item['icon'] ?? 'fa-check-circle' }}"></i>
                                <span>{{ $item['title'] ?? '' }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    @endforeach

    <!-- Retailer / Wholesaler Inquiry Form Section -->
    <section id="wholesale-inquiry" class="shv-container my-5">
        <div class="card border-0 shadow-sm" style="border-radius: 20px; background: #F9FAFB; border: 1px solid #E5E7EB !important;">
            <div class="card-body p-4 p-md-5">
                <div class="row align-items-center">
                    <div class="col-lg-5 mb-4 mb-lg-0">
                        <span class="badge px-3 py-2 mb-2" style="background: var(--shv-purple-soft); color: var(--shv-purple); font-weight: 700;">
                            B2B &amp; DEALER SUPPORT
                        </span>
                        <h3 class="font-weight-bold mb-2">Partner With Shivam's</h3>
                        <p class="text-muted mb-3">
                            Submit your shop details to receive wholesale catalogs, dealer margin sheets, and instant price access approval.
                        </p>
                        <div class="small text-muted">
                            <div class="mb-2"><i class="fas fa-check-circle text-danger mr-2"></i> Direct manufacturer-level pricing</div>
                            <div class="mb-2"><i class="fas fa-check-circle text-danger mr-2"></i> Fast Pan-India transport &amp; courier dispatch</div>
                            <div><i class="fas fa-check-circle text-danger mr-2"></i> Dedicated replacement warranty support</div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <form action="{{ route('wholesale.inquiry') }}" method="POST" class="row">
                            @csrf
                            <div class="col-md-6 form-group">
                                <label class="small font-weight-bold">Your Name *</label>
                                <input type="text" name="name" class="form-control" required value="{{ old('name', auth()->user()?->name) }}" placeholder="Full name">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="small font-weight-bold">Shop / Business Name</label>
                                <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', auth()->user()?->shop_name) }}" placeholder="Mobile shop or firm name">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="small font-weight-bold">Mobile Number *</label>
                                <input type="text" name="mobile" class="form-control" required value="{{ old('mobile', auth()->user()?->mobile) }}" placeholder="10-digit WhatsApp / mobile">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="small font-weight-bold">Business Type *</label>
                                <select name="business_type" class="form-control" required>
                                    <option value="retailer">Mobile Retailer</option>
                                    <option value="wholesaler">Wholesaler / Bulk Buyer</option>
                                    <option value="distributor">Regional Distributor</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="small font-weight-bold">City</label>
                                <input type="text" name="city" class="form-control" value="{{ old('city', auth()->user()?->city) }}" placeholder="City / State">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="small font-weight-bold">Email (Optional)</label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', auth()->user()?->email) }}" placeholder="email@example.com">
                            </div>
                            <div class="col-12 form-group">
                                <label class="small font-weight-bold">Requirement / Message</label>
                                <textarea name="message" rows="2" class="form-control" placeholder="Tell us which categories or bulk quantities you need...">{{ old('message') }}</textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="shv-btn-red">
                                    <i class="fas fa-paper-plane"></i> Submit Wholesale Inquiry
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Reel Player Modal -->
    <div class="modal fade" id="shvReelModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-0" style="border-radius: 18px; overflow: hidden;">
                <div class="modal-header border-secondary">
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0" id="shvReelModalTitle">Product Reel</h5>
                        <div class="small text-muted" id="shvReelModalCaption"></div>
                    </div>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-2" id="shvReelModalBody"></div>
                <div class="modal-footer border-secondary justify-content-between">
                    <a id="shvReelExternalLink" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-pill">
                        <i class="fas fa-external-link-alt mr-1"></i> Open Original Video
                    </a>
                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-3" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection
