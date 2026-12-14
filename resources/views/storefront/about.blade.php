@extends('layouts.storefront')

@php
    $siteName = $siteSettings['site_name'] ?? "Shivam's";
    $tagline = $siteSettings['site_tagline'] ?? 'Mobile Accessories • High-Quality • Reliable • Affordable';
    $footerAbout = $siteSettings['footer_about'] ?? "Shivam's is a trusted Indian mobile accessories brand delivering high-performance chargers, braided cables, TWS earbuds, powerbanks, and bulk supply solutions nationwide.";

    $retailerContent = $retailerSection?->content ?? [];
    $rawShopPath = !empty($retailerContent['image']) ? ltrim((string) $retailerContent['image'], '/') : 'uploads/categories/Shivam’s Red-and-White Shopfront.png';
    if ($rawShopPath === 'uploads/seed/retailer-shop.svg') {
        $rawShopPath = 'uploads/categories/Shivam’s Red-and-White Shopfront.png';
    }
    $encodedShopPath = collect(explode('/', $rawShopPath))->map(fn ($seg) => rawurlencode($seg))->implode('/');
    $shopImg = asset($encodedShopPath);

    $waNumber = preg_replace('/[^0-9]/', '', (string) ($siteSettings['whatsapp_number'] ?? '918987017699'));
    $waHref = 'https://wa.me/' . $waNumber . '?text=' . urlencode("Hello Shivam's Team, I would like to connect regarding your mobile accessories catalog and ordering.");
    $waChannelHref = $siteSettings['whatsapp_channel_url'] ?? '';
    $igHref = $siteSettings['instagram_url'] ?? '';

    $benefits = $benefitsSection?->content['items'] ?? [
        ['icon' => 'fa-shipping-fast', 'title' => 'Pan India Delivery'],
        ['icon' => 'fa-shield-alt', 'title' => 'Genuine Products'],
        ['icon' => 'fa-sync-alt', 'title' => 'Easy Replacement'],
        ['icon' => 'fa-headset', 'title' => 'After-Sales Support'],
    ];

    $totalCategories = $categories->count();
    $totalProducts = (int) ($activeProductCount ?? 0);
    $totalCollections = $priceGroups->count();
@endphp

@section('title', 'About Us — ' . $siteName . ' Mobile Accessories')
@section('canonical_url', route('about'))

@section('content')
    <div class="shv-container shv-about-page">
        <!-- Hero Overview -->
        <section class="shv-about-hero">
            <div class="shv-about-hero-content">
                <div class="shv-about-eyebrow">
                    <i class="fas fa-award"></i>
                    <span>SINCE 2002 • INDIAN MOBILE ACCESSORIES BRAND</span>
                </div>
                <h1 class="shv-about-title">
                    About <span>{{ $siteName }}</span> Mobile Accessories
                </h1>
                <p class="shv-about-lead">{{ $footerAbout }}</p>
                <p class="shv-about-tagline">{{ $tagline }}</p>

                <div class="shv-about-cta-row">
                    <a href="{{ route('order.categories') }}" class="shv-btn-red shv-about-cta-btn">
                        <i class="fas fa-boxes"></i> Order Now
                    </a>
                    <a href="{{ route('products.index') }}" class="shv-btn-outline shv-about-cta-btn">
                        <i class="fas fa-th-large"></i> Browse Catalog
                    </a>
                    @if(!empty($waNumber))
                        <a href="{{ $waHref }}" target="_blank" rel="noopener" class="shv-about-wa-btn">
                            <i class="fab fa-whatsapp"></i> WhatsApp Team
                        </a>
                    @endif
                </div>
            </div>

            <div class="shv-about-hero-visual">
                <div class="shv-about-shopfront-frame">
                    <img src="{{ $shopImg }}" alt="{{ $siteName }} Storefront & Brand Showcase">
                    <div class="shv-about-shopfront-badge">
                        <i class="fas fa-map-marker-alt text-danger"></i>
                        <span>Gaya, Bihar &bull; Pan India Supply</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Key Numbers Strip -->
        <section class="shv-about-stats">
            <div class="shv-about-stat-card">
                <div class="shv-about-stat-val">2002</div>
                <div class="shv-about-stat-label">Heritage &amp; Trust</div>
            </div>
            <div class="shv-about-stat-card">
                <div class="shv-about-stat-val">{{ $totalCollections }}</div>
                <div class="shv-about-stat-label">Core Product Lines</div>
            </div>
            <div class="shv-about-stat-card">
                <div class="shv-about-stat-val">{{ $totalCategories }}</div>
                <div class="shv-about-stat-label">Active Categories</div>
            </div>
            <div class="shv-about-stat-card">
                <div class="shv-about-stat-val">{{ $totalProducts }}+</div>
                <div class="shv-about-stat-label">Ready-to-Order SKUs</div>
            </div>
        </section>

        <!-- Brand Story & Quality Standards -->
        <section class="shv-about-two-col">
            <article class="shv-about-card">
                <div class="shv-about-card-head">
                    <span class="shv-about-card-icon is-red"><i class="fas fa-building"></i></span>
                    <div>
                        <h2>Who We Are</h2>
                        <p>Headquartered in Gaya, Bihar &bull; Serving India Nationwide</p>
                    </div>
                </div>
                <p class="shv-about-copy">
                    From everyday fast-charging adapters and braided data cables to long-standby wireless neckbands, TWS earbuds, powerbanks, dual-IC batteries, memory cards, and car accessories, <strong>{{ $siteName }}</strong> builds fast-moving mobile essentials engineered for daily reliability and strong counter demand.
                </p>
                <p class="shv-about-copy mb-0">
                    Headquartered at <strong>{{ $siteSettings['contact_address'] ?? 'A.N Road Dukh Harni Mandir Gaya 823001' }}</strong>, we operate under registered GST compliance and a dedicated online ordering platform designed to make catalog discovery, MOQ cart building, and invoice tracking effortless across India.
                </p>
            </article>

            <article class="shv-about-card">
                <div class="shv-about-card-head">
                    <span class="shv-about-card-icon is-gold"><i class="fas fa-certificate"></i></span>
                    <div>
                        <h2>Engineering &amp; Quality Standards</h2>
                        <p>Tested for Indian Conditions &bull; Ready for Display</p>
                    </div>
                </div>
                <ul class="shv-about-spec-list">
                    <li>
                        <i class="fas fa-bolt text-danger"></i>
                        <div>
                            <strong>Fast Charging &amp; BIS-Ready Hardware</strong>
                            <span>GaN &amp; PD 3.0 wall and car chargers built with multi-layer surge and temperature protection.</span>
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-headphones text-danger"></i>
                        <div>
                            <strong>220H–250H Standby Wireless Audio</strong>
                            <span>Signature neckbands and TWS earbuds tuned for clear voice calls, deep bass, and extended backup.</span>
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-plug text-danger"></i>
                        <div>
                            <strong>10,000+ Bend-Tested Braided Cables &amp; Dual-IC Batteries</strong>
                            <span>Reinforced connectors, smart power delivery, and display-ready retail box packaging on every unit.</span>
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-sync-alt text-danger"></i>
                        <div>
                            <strong>6 Months Replacement Support</strong>
                            <span>Backed by {{ $siteName }} quality assurance and dependable after-sales replacement service.</span>
                        </div>
                    </li>
                </ul>
            </article>
        </section>

        <!-- Product Collections -->
        @if($priceGroups->isNotEmpty())
            <section class="shv-about-section">
                <div class="shv-about-section-head">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span class="shv-heading-accent"></span>
                        <h2>Our Core Collections</h2>
                    </div>
                    <a href="{{ route('order.categories') }}" class="shv-btn-outline shv-about-link-pill">
                        View All Collections <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <div class="shv-about-collections-grid">
                    @foreach($priceGroups as $group)
                        <a href="{{ route('collections.show', $group->slug) }}" class="shv-about-collection-card">
                            <div class="shv-about-collection-thumb">
                                <img src="{{ $group->image_url }}" alt="{{ $group->name }}">
                                @if(!empty($group->code))
                                    <span class="shv-about-collection-code">{{ $group->code }}</span>
                                @endif
                            </div>
                            <div class="shv-about-collection-body">
                                <h3>{{ $group->name }}</h3>
                                <p>{{ $group->description ?: "Explore {$group->name} ready stock and fast-moving SKUs." }}</p>
                                <span class="shv-about-collection-cta">
                                    Explore Collection <i class="fas fa-chevron-right"></i>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Active Categories Grid -->
        @if($categories->isNotEmpty())
            <section class="shv-about-section">
                <div class="shv-about-section-head">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span class="shv-heading-accent"></span>
                        <h2>Product Categories We Supply</h2>
                    </div>
                    <a href="{{ route('products.index') }}" class="shv-btn-outline shv-about-link-pill">
                        All Products <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <div class="shv-about-cat-grid">
                    @foreach($categories as $category)
                        <a href="{{ route('categories.show', $category->slug) }}" class="shv-about-cat-card">
                            <div class="shv-about-cat-img">
                                <img src="{{ $category->image_url }}" alt="{{ $category->name }}" loading="lazy">
                            </div>
                            <div class="shv-about-cat-info">
                                <div class="shv-about-cat-name">{{ $category->name }}</div>
                                <div class="shv-about-cat-count">{{ $category->products_count }} Active Product(s)</div>
                            </div>
                            <i class="fas fa-chevron-right shv-about-cat-arrow"></i>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Why Shivam's & How Online Ordering Works -->
        <section class="shv-about-section">
            <div class="shv-about-section-head">
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span class="shv-heading-accent"></span>
                    <h2>Why Partners &amp; Shoppers Trust {{ $siteName }}</h2>
                </div>
            </div>

            <div class="shv-about-pillars-grid">
                @foreach($benefits as $index => $benefit)
                    @php
                        $descriptions = [
                            'Pan India Delivery' => 'Nationwide dispatch network fulfilling bulk orders and counter restocks with reliable turnaround.',
                            'Genuine Products' => 'India tested, retail-box packed accessories engineered for consistent performance and low return rates.',
                            'Easy Replacement' => 'Smooth replacement policy designed to protect partner margins and customer confidence.',
                            'After-Sales Support' => 'Responsive direct support via phone, WhatsApp, and online order history tracking.',
                        ];
                        $title = $benefit['title'] ?? 'Trusted Quality';
                    @endphp
                    <div class="shv-about-pillar-card">
                        <div class="shv-about-pillar-icon">
                            <i class="fas {{ $benefit['icon'] ?? 'fa-check-circle' }}"></i>
                        </div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $descriptions[$title] ?? 'Consistent quality, clear pricing visibility, and dependable order fulfillment across India.' }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- How Ordering Works -->
        <section class="shv-about-steps-wrap">
            <div class="shv-about-steps-head">
                <h2>Simple Digital Ordering &amp; PDF Invoices</h2>
                <p>Built for speed from catalog selection to downloadable category-wise invoices.</p>
            </div>
            <div class="shv-about-steps-grid">
                <div class="shv-about-step-item">
                    <span class="shv-about-step-num">01</span>
                    <h3>Create Your Account</h3>
                    <p>Sign up in seconds with your mobile number or email and request account price visibility.</p>
                </div>
                <div class="shv-about-step-item">
                    <span class="shv-about-step-num">02</span>
                    <h3>Build Your Order Cart</h3>
                    <p>Select products category-wise across All Accessories, Running Schemes, and Batteries with MOQ control.</p>
                </div>
                <div class="shv-about-step-item">
                    <span class="shv-about-step-num">03</span>
                    <h3>Submit &amp; Download Invoice PDF</h3>
                    <p>No online payment gate at checkout — confirm orders immediately and download organized Order PDFs anytime.</p>
                </div>
            </div>
        </section>

        <!-- Head Office & Direct Channels -->
        <section class="shv-about-contact-card">
            <div class="shv-about-contact-left">
                <span class="shv-about-contact-badge">HEAD OFFICE &amp; SUPPORT</span>
                <h2>Connect With {{ $siteName }}</h2>
                <p class="shv-about-copy mb-3">
                    Have questions about product availability, bulk orders, running schemes, or replacement support? Reach our team directly during business hours.
                </p>

                <ul class="shv-about-contact-list">
                    @if(!empty($siteSettings['contact_address']))
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <strong>Head Office</strong>
                                <span>{{ $siteSettings['contact_address'] }}</span>
                            </div>
                        </li>
                    @endif
                    @if(!empty($siteSettings['contact_phone']))
                        <li>
                            <i class="fas fa-phone-alt"></i>
                            <div>
                                <strong>Call / Helpline</strong>
                                <span>{{ $siteSettings['contact_phone'] }}</span>
                            </div>
                        </li>
                    @endif
                    @if(!empty($siteSettings['contact_email']))
                        <li>
                            <i class="fas fa-envelope"></i>
                            <div>
                                <strong>Email</strong>
                                <span>{{ $siteSettings['contact_email'] }}</span>
                            </div>
                        </li>
                    @endif
                    @if(!empty($siteSettings['business_hours']))
                        <li>
                            <i class="far fa-clock"></i>
                            <div>
                                <strong>Business Hours</strong>
                                <span>{{ $siteSettings['business_hours'] }}</span>
                            </div>
                        </li>
                    @endif
                    @if(!empty($siteSettings['gst_info']))
                        <li>
                            <i class="fas fa-receipt"></i>
                            <div>
                                <strong>Registration</strong>
                                <span>{{ $siteSettings['gst_info'] }}</span>
                            </div>
                        </li>
                    @endif
                </ul>
            </div>

            <div class="shv-about-contact-right">
                <div class="shv-about-connect-box">
                    <h3>Direct Channels &amp; Inquiries</h3>
                    <p>Join our official updates channel or send an inquiry straight to our dispatch desk.</p>

                    <div class="shv-about-connect-actions">
                        @if(!empty($waNumber))
                            <a href="{{ $waHref }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill shv-about-connect-btn">
                                <i class="fab fa-whatsapp"></i> Chat on WhatsApp
                            </a>
                        @endif
                        @if(!empty($waChannelHref))
                            <a href="{{ $waChannelHref }}" target="_blank" rel="noopener" class="btn btn-dark rounded-pill shv-about-connect-btn">
                                <i class="fab fa-whatsapp text-success"></i> Official WhatsApp Channel
                            </a>
                        @endif
                        @if(!empty($igHref))
                            <a href="{{ $igHref }}" target="_blank" rel="noopener" class="btn btn-outline-danger rounded-pill shv-about-connect-btn">
                                <i class="fab fa-instagram"></i> Follow on Instagram
                            </a>
                        @endif
                        <a href="{{ route('home') }}#wholesale-inquiry" class="shv-btn-red shv-about-connect-btn justify-content-center">
                            <i class="fas fa-handshake"></i> Open B2B Partner Form
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
