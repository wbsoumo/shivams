<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="visitor-ping-url" content="{{ route('visitor.ping', [], false) }}">
    <meta name="analytics-view-id" content="{{ request()->attributes->get('analytics_view_id', '') }}">
    <title>@yield('title', ($siteSettings['site_name'] ?? "Shivam's") . ' — Mobile Accessories & Wholesale Ordering')
    </title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet"
        href="{{ asset('css/shivams.css') }}?v={{ file_exists(public_path('css/shivams.css')) ? filemtime(public_path('css/shivams.css')) : '20261201' }}">
    <style>
        :root {
            --shv-hero-h-mobile: {{ (int) ($siteSettings['hero_banner_height_mobile'] ?? 180) }}px;
            --shv-hero-h-tablet: {{ (int) ($siteSettings['hero_banner_height_tablet'] ?? 340) }}px;
            --shv-hero-h-desktop: {{ (int) ($siteSettings['hero_banner_height_desktop'] ?? 460) }}px;
            --shv-col-banner-h-mobile: {{ (int) ($siteSettings['collection_banner_height_mobile'] ?? 140) }}px;
            --shv-col-banner-h-tablet: {{ (int) ($siteSettings['collection_banner_height_tablet'] ?? 260) }}px;
            --shv-col-banner-h-desktop: {{ (int) ($siteSettings['collection_banner_height_desktop'] ?? 360) }}px;
        }
    </style>
    @stack('styles')
</head>

<body>
    @php
        $siteName = $siteSettings['site_name'] ?? "Shivam's";
        $siteLogo = $siteSettings['site_logo'] ?? '';
        $whatsappNumber = preg_replace('/[^0-9]/', '', (string) ($siteSettings['whatsapp_number'] ?? '918987017699'));
        $whatsappPrefill = urlencode((string) ($siteSettings['whatsapp_prefill'] ?? "Hello Shivam's Team!"));
        $whatsappHref = 'https://wa.me/' . $whatsappNumber . '?text=' . $whatsappPrefill;
        $whatsappChannelHref = $siteSettings['whatsapp_channel_url'] ?? '';
        $instagramHref = $siteSettings['instagram_url'] ?? 'https://www.instagram.com/';
        $showFloating = ($siteSettings['show_floating_social'] ?? '1') === '1';
    @endphp

    <!-- Sticky Header -->
    <header class="shv-header">
        <div class="shv-container">
            <div class="shv-nav-row">
                <!-- Left: Mobile Hamburger & Desktop Navigation -->
                <div class="shv-nav-left">
                    <button type="button" id="shvOpenDrawer" class="shv-icon-btn shv-mobile-toggle" aria-label="Menu">
                        <i class="fas fa-bars"></i>
                    </button>

                    <nav class="shv-nav-links">
                        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Home</a>
                        <a href="{{ route('order.categories') }}"
                            class="{{ request()->routeIs('order.categories', 'collections.show') ? 'active' : '' }}">Order
                            Now</a>
                        <a href="{{ route('products.index') }}"
                            class="{{ request()->routeIs('products.*') ? 'active' : '' }}">Products</a>
                        <a href="{{ route('home') }}#retailer-wholesale">Wholesale</a>
                        <a href="{{ route('home') }}#contact-footer">Contact</a>
                    </nav>
                </div>

                <!-- Center: Horizontally Centered Brand Logo -->
                <a href="{{ route('home') }}" class="shv-brand">
                    @if(!empty($siteLogo))
                        <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}" class="shv-logo-img">
                    @else
                        <span>{{ $siteName }}<sup>&reg;</sup></span>
                    @endif
                </a>

                <!-- Right: Search, Account & Cart -->
                <div class="shv-actions">
                    <form action="{{ route('products.index') }}" method="GET" class="shv-search-wrap">
                        <input type="text" name="q" id="shvDesktopSearchInput" value="{{ request('q') }}"
                            class="shv-search-input" placeholder="Search products or Model number" autocomplete="off"
                            data-suggestions-url="{{ route('products.suggestions') }}">
                        <button type="submit" class="shv-search-btn" aria-label="Search"><i
                                class="fas fa-search"></i></button>
                        <div id="shvSearchDropdown" class="shv-search-dropdown"></div>
                    </form>

                    <button type="button" id="shvMobileSearchToggle" class="shv-icon-btn shv-mobile-search-trigger"
                        aria-label="Search">
                        <i class="fas fa-search"></i>
                    </button>

                    @auth
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.dashboard') }}"
                            class="shv-account-pill">
                            <i class="fas fa-user-circle text-danger"></i>
                            <span>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 12) }}</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="shv-account-pill">
                            <i class="far fa-user text-danger"></i>
                            <span>Login</span>
                        </a>
                    @endauth

                    <a href="{{ route('cart.index') }}" class="shv-icon-btn" aria-label="Order Cart">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="shv-cart-badge">{{ $cartItemCount ?? 0 }}</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Mobile Expandable Search Bar -->
        <div id="shvMobileSearchBar" class="shv-mobile-search-bar">
            <form action="{{ route('products.index') }}" method="GET" class="d-flex" style="gap: 8px;">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control rounded-pill"
                    placeholder="Search products or Model number">
                <button type="submit" class="shv-btn-red px-3 py-2"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </header>

    <!-- Mobile Slide-Out Drawer -->
    <div id="shvDrawerBackdrop" class="shv-drawer-backdrop"></div>
    <aside id="shvMobileDrawer" class="shv-drawer" aria-label="Mobile Menu">
        <div class="shv-drawer-header">
            <a href="{{ route('home') }}" class="shv-drawer-logo-link">
                @if(!empty($siteLogo))
                    <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}" class="shv-drawer-logo">
                @else
                    <span class="shv-brand" style="font-size: 24px;">{{ $siteName }}<sup>&reg;</sup></span>
                @endif
            </a>
            <button type="button" id="shvCloseDrawer" class="shv-drawer-close" aria-label="Close Menu">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="shv-drawer-body">
            @auth
                <div class="shv-drawer-profile">
                    <i class="fas fa-crown shv-drawer-watermark" aria-hidden="true"></i>
                    <div class="shv-drawer-profile-top">
                        <div class="shv-drawer-avatar">
                            @if(auth()->user()->profile_photo_url)
                                <img src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}" class="shv-drawer-avatar-img">
                            @else
                                <i class="fas fa-user"></i>
                            @endif
                        </div>
                        <div class="min-width-0">
                            <div class="shv-drawer-user-name">{{ auth()->user()->name }}</div>
                            <div class="shv-drawer-user-sub">
                                {{ auth()->user()->shop_name ?? auth()->user()->mobile ?? auth()->user()->email }}</div>
                        </div>
                    </div>
                    <div class="shv-drawer-profile-actions">
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.dashboard') }}"
                            class="shv-drawer-btn-primary">
                            <i class="far fa-user"></i>
                            <span>{{ auth()->user()->isAdmin() ? 'Admin Panel' : 'My Account' }}</span>
                        </a>
                        <form action="{{ route('logout') }}" method="POST" class="d-flex m-0">
                            @csrf
                            <button type="submit" class="shv-drawer-btn-outline w-100">
                                <i class="fas fa-sign-out-alt text-danger"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="shv-drawer-profile">
                    <i class="fas fa-crown shv-drawer-watermark" aria-hidden="true"></i>
                    <div class="shv-drawer-profile-top">
                        <div class="shv-drawer-avatar">
                            <i class="far fa-user"></i>
                        </div>
                        <div class="min-width-0">
                            <div class="shv-drawer-user-name">{{ $siteName }}</div>
                            <div class="shv-drawer-user-sub">Mobile Accessories Store</div>
                        </div>
                    </div>
                    <div class="shv-drawer-profile-actions">
                        <a href="{{ route('login') }}" class="shv-drawer-btn-primary">
                            <i class="fas fa-sign-in-alt"></i>
                            <span>Login</span>
                        </a>
                        <a href="{{ route('register') }}" class="shv-drawer-btn-outline">
                            <i class="fas fa-user-plus text-danger"></i>
                            <span>Register</span>
                        </a>
                    </div>
                </div>
            @endauth

        <ul class="shv-drawer-nav">
            <li>
                <a href="{{ route('home') }}" class="shv-drawer-link {{ request()->routeIs('home') ? 'is-active' : '' }}">
                    <span class="shv-drawer-nav-icon is-red"><i class="fas fa-home"></i></span>
                    <span class="shv-drawer-link-text">Home</span>
                    <i class="fas fa-chevron-right shv-drawer-chevron"></i>
                </a>
            </li>
            <li>
                @php
                    $ordersUrl = auth()->check() && auth()->user()->isAdmin()
                        ? route('admin.orders.index')
                        : route('account.section', 'orders');
                    $ordersActive = request()->routeIs('account.orders.*', 'admin.orders.*')
                        || (request()->routeIs('account.section') && request()->route('section') === 'orders');
                @endphp
                <a href="{{ $ordersUrl }}" class="shv-drawer-link {{ $ordersActive ? 'is-active' : '' }}">
                    <span class="shv-drawer-nav-icon is-purple"><i class="fas fa-receipt"></i></span>
                    <span class="shv-drawer-link-text">Orders</span>
                    <i class="fas fa-chevron-right shv-drawer-chevron"></i>
                </a>
            </li>
            <li>
                <a href="{{ route('products.index') }}" class="shv-drawer-link {{ request()->routeIs('products.*') && !request()->boolean('new_launches') ? 'is-active' : '' }}">
                    <span class="shv-drawer-nav-icon is-pink"><i class="fas fa-layer-group"></i></span>
                    <span class="shv-drawer-link-text">All Products</span>
                    <i class="fas fa-chevron-right shv-drawer-chevron"></i>
                </a>
            </li>
            <li>
                <a href="{{ route('products.index', ['new_launches' => 1]) }}" class="shv-drawer-link {{ request()->boolean('new_launches') ? 'is-active' : '' }}">
                    <span class="shv-drawer-nav-icon is-crimson"><i class="fas fa-rocket"></i></span>
                    <span class="shv-drawer-link-text">
                        <span>New Launches</span>
                        <span class="shv-drawer-new-badge">NEW</span>
                    </span>
                    <i class="fas fa-chevron-right shv-drawer-chevron"></i>
                </a>
            </li>
            <li>
                <a href="{{ route('about') }}" class="shv-drawer-link {{ request()->routeIs('about') ? 'is-active' : '' }}">
                    <span class="shv-drawer-nav-icon is-amber"><i class="fas fa-info-circle"></i></span>
                    <span class="shv-drawer-link-text">About Us</span>
                    <i class="fas fa-chevron-right shv-drawer-chevron"></i>
                </a>
            </li>
        </ul>

        <div class="shv-drawer-cat-head">
            <span class="shv-drawer-cat-ribbon">CATEGORIES</span>
            <button
                type="button"
                class="shv-drawer-cat-toggle"
                data-toggle="collapse"
                data-target="#shvDrawerCategoriesCollapse"
                aria-expanded="true"
                aria-controls="shvDrawerCategoriesCollapse"
                aria-label="Toggle Categories"
            >
                <i class="fas fa-chevron-down"></i>
            </button>
        </div>

        <div id="shvDrawerCategoriesCollapse" class="collapse show">
            <ul class="shv-drawer-cat-list">
                @foreach($navCategories ?? [] as $cat)
                    <li>
                        <a href="{{ route('categories.show', $cat->slug) }}" class="shv-drawer-cat-item">
                            <span class="shv-drawer-cat-thumb-wrap">
                                <img src="{{ $cat->image_url }}" alt="{{ $cat->name }}" class="shv-drawer-cat-thumb" loading="lazy">
                            </span>
                            <span class="shv-drawer-cat-name">{{ $cat->name }}</span>
                            <i class="fas fa-chevron-right shv-drawer-chevron"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</aside>

    <!-- Flash Notifications -->
    @if(session('success') || session('error') || session('info'))
        <div class="shv-container mt-3">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif
            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-info-circle mr-1"></i> {{ session('info') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    <!-- Footer -->
    <footer id="contact-footer" class="shv-footer">
        <div class="shv-container">
            <div class="shv-footer-grid">
                <div class="shv-footer-brand-col">
                    @if(!empty($siteLogo))
                        <div class="shv-footer-logo-box mb-3">
                            <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}">
                        </div>
                    @else
                        <div class="shv-brand text-white mb-2" style="font-size: 28px;">{{ $siteName }}<sup>&reg;</sup>
                        </div>
                    @endif
                    <p class="shv-footer-about mb-3">{{ $siteSettings['footer_about'] ?? '' }}</p>
                    <div class="shv-footer-social">
                        @if(!empty($whatsappNumber))
                            <a href="{{ $whatsappHref }}" target="_blank" rel="noopener"
                                class="btn btn-sm btn-success rounded-pill shv-footer-social-btn">
                                <i class="fab fa-whatsapp"></i><span>WhatsApp</span>
                            </a>
                        @endif
                        @if(!empty($whatsappChannelHref))
                            <a href="{{ $whatsappChannelHref }}" target="_blank" rel="noopener"
                                class="btn btn-sm rounded-pill shv-footer-social-btn shv-footer-channel-btn">
                                <i class="fab fa-whatsapp"></i><span>Channel</span>
                            </a>
                        @endif
                        @if(!empty($instagramHref))
                            <a href="{{ $instagramHref }}" target="_blank" rel="noopener"
                                class="btn btn-sm btn-outline-light rounded-pill shv-footer-social-btn">
                                <i class="fab fa-instagram"></i><span>Instagram</span>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="shv-footer-links-col">
                    <h4>Quick Links</h4>
                    <ul class="shv-footer-links">
                        <li><a href="{{ route('home') }}">Home</a></li>
                        <li><a href="{{ route('products.index') }}">All Products</a></li>
                        <li><a href="{{ route('products.index', ['new_launches' => 1]) }}">New Launches</a></li>
                        <li><a href="{{ route('about') }}">About Us</a></li>
                        <li><a href="{{ route('cart.index') }}">Order Cart</a></li>
                        <li><a href="{{ route('login') }}">Account Login</a></li>
                        <li><a href="{{ route('register') }}">Create Account</a></li>
                    </ul>
                </div>

                <div class="shv-footer-links-col">
                    <h4>Categories</h4>
                    <ul class="shv-footer-links">
                        @foreach(($navCategories ?? collect())->take(7) as $cat)
                            <li><a href="{{ route('categories.show', $cat->slug) }}">{{ $cat->name }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <div class="shv-footer-contact-col">
                    <h4>Contact Us</h4>
                    <ul class="shv-footer-links shv-footer-contact-list">
                        @if(!empty($siteSettings['contact_address']))
                            <li><i class="fas fa-map-marker-alt text-danger"></i><span>{{ $siteSettings['contact_address'] }}</span></li>
                        @endif
                        @if(!empty($siteSettings['contact_phone']))
                            <li><i class="fas fa-phone-alt text-danger"></i><span>{{ $siteSettings['contact_phone'] }}</span></li>
                        @endif
                        @if(!empty($siteSettings['contact_email']))
                            <li><i class="fas fa-envelope text-danger"></i><span>{{ $siteSettings['contact_email'] }}</span></li>
                        @endif
                        @if(!empty($siteSettings['business_hours']))
                            <li><i class="far fa-clock text-danger"></i><span>{{ $siteSettings['business_hours'] }}</span></li>
                        @endif
                        @if(!empty($siteSettings['gst_info']))
                            <li class="shv-footer-gst"><i class="fas fa-receipt text-danger"></i><span>{{ $siteSettings['gst_info'] }}</span></li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="shv-footer-bottom">
                <div>&copy; {{ date('Y') }} {{ $siteName }} Mobile Accessories. All Rights Reserved.</div>
                <div>{{ $siteName }} Online Ordering Platform</div>
            </div>
        </div>
    </footer>

    @if($showFloating)
        <div class="shv-floating-social">
            @if(!empty($whatsappNumber))
                <a href="{{ $whatsappHref }}" target="_blank" rel="noopener" class="shv-float-btn shv-float-wa"
                    title="Chat on WhatsApp" aria-label="Chat on WhatsApp">
                    <i class="fab fa-whatsapp"></i>
                </a>
            @endif
            @if(!empty($instagramHref))
                <a href="{{ $instagramHref }}" target="_blank" rel="noopener" class="shv-float-btn shv-float-ig"
                    title="Follow on Instagram" aria-label="Follow on Instagram">
                    <i class="fab fa-instagram"></i>
                </a>
            @endif
        </div>
    @endif

    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script
        src="{{ asset('js/shivams.js') }}?v={{ file_exists(public_path('js/shivams.js')) ? filemtime(public_path('js/shivams.js')) : '20261201' }}"></script>
    @stack('scripts')
</body>

</html>