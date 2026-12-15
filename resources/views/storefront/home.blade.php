@extends('layouts.storefront')

@section('title', !empty($siteSettings['seo_meta_title']) ? $siteSettings['seo_meta_title'] : (($siteSettings['site_name'] ?? "Shivam's") . ' — Mobile Accessories Wholesale & Retail Ordering'))
@section('canonical_url', route('home'))

@push('schema_json')
@php
    $orgName = $siteSettings['site_name'] ?? "Shivam's";
    $orgSameAs = array_values(array_filter([
        $siteSettings['instagram_url'] ?? '',
        $siteSettings['whatsapp_channel_url'] ?? '',
    ]));
    $orgSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $orgName,
        'url' => route('home'),
        'logo' => !empty($siteSettings['site_logo']) ? asset(ltrim((string) $siteSettings['site_logo'], '/')) : null,
        'description' => !empty($siteSettings['seo_meta_description']) ? $siteSettings['seo_meta_description'] : ($siteSettings['footer_about'] ?? null),
        'telephone' => $siteSettings['contact_phone'] ?? null,
        'email' => $siteSettings['contact_email'] ?? null,
        'sameAs' => !empty($orgSameAs) ? $orgSameAs : null,
    ]);
    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $orgName,
        'url' => route('home'),
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => route('products.index') . '?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    @foreach($sections as $sectionKey => $section)
        @if($sectionKey === 'hero_banner' && $banners->isNotEmpty())
            @php
                $heroBanners = $banners->values();
                $primaryBanner = $heroBanners->first();
            @endphp
            <!-- Full-Width Edge-to-Edge Primary Hero Slider + Two Side-by-Side CTAs Below -->
            <section class="shv-hero-section">
                <div class="shv-hero-slider-wrap">
                    <div class="shv-hero-track" id="shvHeroTrack">
                        @foreach($heroBanners as $idx => $banner)
                            <div class="shv-hero-slide {{ $idx === 0 ? 'active' : '' }}">
                                <div class="shv-hero-media">
                                    <img class="shv-hero-fg" src="{{ $banner->image_url }}" alt="{{ $banner->title }}">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if($heroBanners->count() > 1)
                    <div class="shv-carousel-dots" id="shvHeroDots">
                        @foreach($heroBanners as $idx => $banner)
                            <button type="button" class="shv-carousel-dot {{ $idx === 0 ? 'active' : '' }}"
                                aria-label="Slide {{ $idx + 1 }}">
                                <span class="shv-carousel-dot-fill"></span>
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="shv-hero-actions-bar">
                    <div class="shv-container">
                        <div class="shv-hero-actions">
                            <a href="{{ route('order.categories') }}" class="shv-btn-red shv-hero-cta shv-hero-cta-primary">
                                <i class="fas fa-boxes"></i>
                                <span>Order Now</span>
                            </a>
                            <a href="{{ route('explore.categories') }}"
                                class="shv-btn-outline shv-hero-cta shv-hero-cta-secondary">
                                <i class="fas fa-th-large"></i>
                                <span>Explore Products</span>
                            </a>
                        </div>
                    </div>
                </div>
            </section>

        @elseif($sectionKey === 'retailer_banner')
            @php
                $c = $section->content ?? [];
                $rawShopPath = !empty($c['image']) ? ltrim((string) $c['image'], '/') : 'uploads/categories/Shivam’s Red-and-White Shopfront.png';
                if ($rawShopPath === 'uploads/seed/retailer-shop.svg') {
                    $rawShopPath = 'uploads/categories/Shivam’s Red-and-White Shopfront.png';
                }
                $encodedShopPath = collect(explode('/', $rawShopPath))->map(fn($seg) => rawurlencode($seg))->implode('/');
                $shopImg = asset($encodedShopPath);
                $waNumber = preg_replace('/[^0-9]/', '', (string) ($siteSettings['whatsapp_number'] ?? '918987017699'));
                $waLink = 'https://wa.me/' . $waNumber . '?text=' . urlencode("Hello Shivam's Team, I am a Retailer/Wholesaler looking for bulk deals & support.");
                $trustBadges = [
                    ['icon' => 'fa-shield-alt', 'label' => 'Trusted Brand'],
                    ['icon' => 'fa-layer-group', 'label' => 'Wide Range'],
                    ['icon' => 'fa-headset', 'label' => 'Best Support'],
                    ['icon' => 'fa-shipping-fast', 'label' => 'Pan India Supply'],
                ];
            @endphp
            <!-- Storefront Left + Retailer/Wholesaler Right + One-Row Buttons + 4 Trust Badges Underneath -->
            <section id="retailer-wholesale" class="shv-container mt-3 mb-2">
                <div class="shv-retailer-card">
                    <div class="shv-retailer-media">
                        <img src="{{ $shopImg }}" alt="Shivam's Retailer & Wholesaler">
                    </div>
                    <div>
                        <h2 class="shv-retailer-title">
                            {{ $c['prefix_text'] ?? 'Are You a' }}
                            <span class="red">{{ $c['highlight_one'] ?? 'Retailer' }}</span>
                            {{ $c['middle_text'] ?? 'or' }}
                            <span class="red">{{ $c['highlight_two'] ?? 'Wholesaler?' }}</span>
                        </h2>
                        <p class="shv-retailer-sub mb-2">Get Best Prices &amp; Dedicated Business Support.</p>
                        <div class="shv-retailer-btns">
                            @if(!empty($waNumber))
                                <a href="{{ $waLink }}" target="_blank" rel="noopener" class="shv-retailer-wa shv-retailer-btn">
                                    <i class="fab fa-whatsapp"></i> WhatsApp Enquiry
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- 4 Trust Options Directly Under the Storefront Section -->
                <div class="shv-trust-strip">
                    @foreach($trustBadges as $pill)
                        <div class="shv-trust-item">
                            <div class="shv-hero-pill-icon">
                                <i class="fas {{ $pill['icon'] }}"></i>
                            </div>
                            <span>{{ $pill['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

        @elseif($sectionKey === 'categories' && $categories->isNotEmpty())
            @php $c = $section->content ?? []; @endphp
            <!-- Shop by Category with Full-Width Looping Rounded Yellow Hexagon Honeycomb -->
            <section class="shv-home-cat-section">
                <div class="shv-container">
                    <div class="shv-section-heading">
                        <h2>{{ $section->title ?: 'Shop by Category' }}</h2>
                    </div>
                </div>

                <div class="shv-category-grid" id="shvCategoryLoopTrack"
                    data-scroll-speed="{{ (int) ($siteSettings['category_scroll_speed'] ?? 22) }}">
                    @foreach($categories as $category)
                        <a href="{{ route('categories.show', $category->slug) }}" class="shv-category-card"
                            title="{{ $category->name }}" aria-label="{{ $category->name }}">
                            <div class="shv-category-thumb">
                                <svg class="shv-hex-bg" viewBox="0 0 100 114" fill="none" aria-hidden="true">
                                    <path d="M50 4 L95 30 L95 84 L50 110 L5 84 L5 30 Z" fill="#FFFFFF" stroke="#D5DAE1"
                                        stroke-width="3.2" stroke-linejoin="round" />
                                    <path d="M50 11.5 L88.5 33.5 L88.5 80.5 L50 102.5 L11.5 80.5 L11.5 33.5 Z" fill="#FFCA08"
                                        stroke="#FFCA08" stroke-width="5.5" stroke-linejoin="round" />
                                </svg>
                                <img src="{{ $category->image_url }}" alt="{{ $category->name }}" decoding="async">
                            </div>
                        </a>
                    @endforeach
                </div>

                @if(($c['show_all_card'] ?? true))
                    <div class="shv-container text-center mt-2">
                        <a href="{{ route('products.index') }}" class="shv-btn-outline py-2 px-4" style="font-size: 13.5px;">
                            {{ $c['all_card_label'] ?? 'All Products' }} <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                @endif
            </section>

        @elseif($sectionKey === 'featured_products' && ($hasActiveProducts || $products->isNotEmpty() || $selectedCategorySlug !== ''))
            <!-- Unified Products Section (12 Products Per Page) -->
            <section id="home-products" class="shv-container shv-home-products-section">
                @include('storefront.partials.home-products', [
                    'categories' => $categories,
                    'products' => $products,
                    'selectedCategorySlug' => $selectedCategorySlug,
                    'selectedCategory' => $selectedCategory,
                ])
            </section>

        @elseif($sectionKey === 'new_launches')
            @php
                $c = $section->content ?? [];
                $launchImg = !empty($c['image']) ? asset(ltrim($c['image'], '/')) : asset('uploads/seed/new-launch-cables.svg');
            @endphp
            <!-- Compact New Launches Card + Larger Photo -->
            <section class="shv-container shv-section-block shv-new-launches-section">
                <div class="shv-new-launches-banner">
                    <div class="shv-new-launches-copy">
                        <h2 class="shv-new-launches-title">
                            <span class="gold">{{ $c['highlight_word'] ?? 'New' }}</span> {{ $c['rest_title'] ?? 'Launches' }}
                        </h2>
                        <p class="mb-3 small" style="color: #E5E7EB; max-width: 380px;">
                            {{ $c['description'] ?? 'Explore Our Latest & Most Innovative Products.' }}
                        </p>
                        <a href="{{ $c['button_link'] ?? route('products.index', ['new_launches' => 1]) }}"
                            class="shv-new-launches-btn">
                            {{ $c['button_text'] ?? 'View All New Launches' }} <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="shv-new-launches-media">
                        <img src="{{ $launchImg }}" alt="New Launches">
                    </div>
                </div>
            </section>

        @elseif($sectionKey === 'reels' && $reels->isNotEmpty())
            <!-- KDM-Style 5-Card Desktop / 2-Card Mobile Looping Reel Carousel -->
            <section id="reels" class="shv-reels-shell my-4 py-2">
                <div class="shv-wavy-heading">
                    <svg class="shv-wave-line" viewBox="0 0 80 12" fill="none" aria-hidden="true">
                        <path d="M2 6 Q 10 1, 18 6 T 34 6 T 50 6 T 66 6 T 78 6" stroke="#D91E2A" stroke-width="2.4"
                            stroke-linecap="round" />
                    </svg>
                    <h2>{{ $section->title ?: 'Product Reels & Shorts' }}</h2>
                    <svg class="shv-wave-line" viewBox="0 0 80 12" fill="none" aria-hidden="true">
                        <path d="M2 6 Q 10 1, 18 6 T 34 6 T 50 6 T 66 6 T 78 6" stroke="#D91E2A" stroke-width="2.4"
                            stroke-linecap="round" />
                    </svg>
                </div>

                <div class="shv-kdm-carousel">
                    <button type="button" class="shv-reel-arrow prev" id="shvReelPrev" aria-label="Previous reel">
                        <i class="fas fa-chevron-left"></i>
                    </button>

                    <div class="shv-reels-track" id="shvReelsTrack">
                        @foreach($reels as $reel)
                            @php $isMp4 = in_array($reel->video_type, ['upload', 'mp4_url'], true) && !empty($reel->playable_source); @endphp
                            <div class="shv-reel-card" data-reel-trigger="1" data-video-type="{{ $reel->video_type }}"
                                data-video-source="{{ $reel->playable_source }}" data-video-original="{{ $reel->video_url }}"
                                data-reel-title="{{ $reel->title }}" data-reel-caption="{{ $reel->caption }}">
                                @if($isMp4)
                                    <video src="{{ $reel->playable_source }}" autoplay muted loop playsinline preload="metadata"
                                        poster="{{ $reel->thumbnail_url }}"></video>
                                @else
                                    <img src="{{ $reel->thumbnail_url }}" alt="{{ $reel->title }}" loading="lazy">
                                    <div class="shv-reel-overlay">
                                        <div class="shv-reel-play"><i class="fas fa-play ml-1"></i></div>
                                        <div class="font-weight-bold text-center" style="font-size: 13px; line-height: 1.25;">
                                            {{ $reel->title }}
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <button type="button" class="shv-reel-arrow next" id="shvReelNext" aria-label="Next reel">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </section>

        @elseif($sectionKey === 'benefits')
            @php $items = $section->content['items'] ?? []; @endphp
            @if(!empty($items))
                <!-- Single-Line Benefits Strip -->
                <section class="shv-container my-4">
                    <div class="shv-benefits-row">
                        @foreach($items as $item)
                            <div class="shv-benefit-inline-item">
                                <i class="fas {{ $item['icon'] ?? 'fa-check-circle' }}"></i>
                                <span>{{ $item['title'] ?? '' }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    @endforeach

    <!-- Partner With Shivam's: One-Line Collapsible (Closed by Default) -->
    @php $hasInquiryErrors = $errors->hasAny(['name', 'mobile', 'business_type', 'email', 'city', 'message']); @endphp
    <section id="wholesale-inquiry" class="shv-container my-4 pb-2">
        <div class="shv-partner-card {{ $hasInquiryErrors ? 'is-open' : '' }}">
            <button type="button" class="shv-partner-toggle" id="shvPartnerToggle"
                aria-expanded="{{ $hasInquiryErrors ? 'true' : 'false' }}" aria-controls="shvPartnerBody">
                <div class="d-flex align-items-center" style="gap: 12px; min-width: 0;">
                    <span class="shv-partner-badge">
                        <i class="fas fa-handshake mr-1"></i> B2B
                    </span>
                    <span class="shv-partner-heading text-truncate">Partner With
                        Shivam's</span>
                    <span class="shv-partner-sub d-none d-md-inline">— Get wholesale catalogs &amp; dealer margin
                        sheets</span>
                </div>
                <span class="shv-partner-arrow-wrap">
                    <i class="fas fa-chevron-down shv-partner-arrow"></i>
                </span>
            </button>

            <div class="shv-partner-body" id="shvPartnerBody">
                <div class="p-4 border-top">
                    <form action="{{ route('wholesale.inquiry') }}" method="POST" class="row">
                        @csrf
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Your Name *</label>
                            <input type="text" name="name" class="form-control" required
                                value="{{ old('name', auth()->user()?->name) }}" placeholder="Full name">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Shop / Business Name</label>
                            <input type="text" name="shop_name" class="form-control"
                                value="{{ old('shop_name', auth()->user()?->shop_name) }}"
                                placeholder="Mobile shop or firm name">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Mobile Number *</label>
                            <input type="text" name="mobile" class="form-control" required
                                value="{{ old('mobile', auth()->user()?->mobile) }}"
                                placeholder="10-digit WhatsApp / mobile">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Business Type *</label>
                            <select name="business_type" class="form-control" required>
                                <option value="retailer">Mobile Retailer</option>
                                <option value="wholesaler">Wholesaler / Bulk Buyer</option>
                                <option value="distributor">Regional Distributor</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">City</label>
                            <input type="text" name="city" class="form-control"
                                value="{{ old('city', auth()->user()?->city) }}" placeholder="City / State">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Email (Optional)</label>
                            <input type="email" name="email" class="form-control"
                                value="{{ old('email', auth()->user()?->email) }}" placeholder="email@example.com">
                        </div>
                        <div class="col-12 form-group">
                            <label class="small font-weight-bold">Requirement / Message</label>
                            <textarea name="message" rows="2" class="form-control"
                                placeholder="Tell us which categories or bulk quantities you need...">{{ old('message') }}</textarea>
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
                    <a id="shvReelExternalLink" href="#" target="_blank" rel="noopener"
                        class="btn btn-sm btn-outline-light rounded-pill">
                        <i class="fas fa-external-link-alt mr-1"></i> Open Original Video
                    </a>
                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-3"
                        data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const section = document.getElementById('home-products');
            if (!section) return;

            let activeController = null;

            async function loadHomeProducts(href, options) {
                const opts = options || {};
                const targetUrl = new URL(href, window.location.origin);
                if (targetUrl.origin !== window.location.origin) {
                    window.location.assign(href);
                    return;
                }

                if (activeController) {
                    activeController.abort();
                }
                activeController = new AbortController();

                const filterStrip = section.querySelector('.shv-cat-filter-wrap');
                const savedScrollLeft = filterStrip ? filterStrip.scrollLeft : 0;
                const grid = section.querySelector('#shvHomeProductsGrid');
                if (grid) {
                    grid.style.opacity = '0.55';
                    grid.style.pointerEvents = 'none';
                }

                try {
                    const res = await fetch(targetUrl.pathname + targetUrl.search, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-Home-Products-Partial': '1',
                            'Accept': 'text/html',
                        },
                        signal: activeController.signal,
                    });

                    if (!res.ok) {
                        window.location.assign(targetUrl.toString());
                        return;
                    }

                    const html = await res.text();
                    section.innerHTML = html;

                    const nextStrip = section.querySelector('.shv-cat-filter-wrap');
                    if (nextStrip) {
                        nextStrip.scrollLeft = savedScrollLeft;
                    }

                    if (typeof window.initShvAjaxCart === 'function') {
                        window.initShvAjaxCart(section);
                    }

                    if (opts.pushHistory !== false) {
                        window.history.pushState(
                            { homeProductsUrl: targetUrl.toString() },
                            '',
                            targetUrl.toString()
                        );
                    }

                    if (opts.scrollToSection) {
                        const top = section.getBoundingClientRect().top + window.scrollY - 76;
                        if (window.scrollY > top) {
                            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                        }
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    window.location.assign(targetUrl.toString());
                }
            }

            section.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                    return;
                }

                const link = e.target.closest('.shv-cat-filter-pill, .shv-home-reset-filter, .shv-pagination a.shv-page-link');
                if (!link || !section.contains(link)) return;

                e.preventDefault();
                const isPagination = Boolean(link.closest('.shv-pagination'));
                const filterCat = link.dataset ? link.dataset.filterCat : '';
                if (filterCat && typeof window.shvTrackCategoryFilter === 'function') {
                    window.shvTrackCategoryFilter(filterCat);
                }
                loadHomeProducts(link.href, {
                    pushHistory: true,
                    scrollToSection: isPagination,
                });
            });

            window.addEventListener('popstate', function () {
                if (window.location.pathname === new URL('{{ route('home') }}', window.location.origin).pathname) {
                    loadHomeProducts(window.location.href, { pushHistory: false, scrollToSection: false });
                }
            });
        });
    </script>
@endpush