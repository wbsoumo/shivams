<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($siteSettings['site_name'] ?? "Shivam's").' — Mobile Accessories & Wholesale Ordering')</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/shivams.css') }}?v={{ file_exists(public_path('css/shivams.css')) ? filemtime(public_path('css/shivams.css')) : '20261201' }}">
    @stack('styles')
</head>
<body>
@php
    $siteName = $siteSettings['site_name'] ?? "Shivam's";
    $siteLogo = $siteSettings['site_logo'] ?? '';
    $whatsappNumber = preg_replace('/[^0-9]/', '', (string) ($siteSettings['whatsapp_number'] ?? '918987017699'));
    $whatsappPrefill = urlencode((string) ($siteSettings['whatsapp_prefill'] ?? "Hello Shivam's Team!"));
    $whatsappHref = 'https://wa.me/'.$whatsappNumber.'?text='.$whatsappPrefill;
    $whatsappChannelHref = $siteSettings['whatsapp_channel_url'] ?? '';
    $instagramHref = $siteSettings['instagram_url'] ?? 'https://www.instagram.com/';
    $showFloating = ($siteSettings['show_floating_social'] ?? '1') === '1';
@endphp

<!-- Top Info Bar -->
<div class="shv-topbar">
    <div class="shv-container shv-topbar-inner">
        <div>
            <i class="fas fa-truck mr-1"></i> Pan India Retailer &amp; Wholesaler Supply
            @if(!empty($siteSettings['contact_phone']))
                <span class="mx-2 d-none d-sm-inline">|</span>
                <span class="d-none d-sm-inline"><i class="fas fa-phone-alt mr-1"></i> {{ $siteSettings['contact_phone'] }}</span>
            @endif
        </div>
        <div class="d-flex align-items-center" style="gap: 14px;">
            @auth
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="text-white font-weight-bold"><i class="fas fa-user-shield mr-1"></i> Admin Panel</a>
                @else
                    <span>
                        @if($canViewPrices)
                            <i class="fas fa-check-circle mr-1"></i> Price Access Enabled
                        @else
                            <i class="fas fa-lock mr-1"></i> Price Access Pending
                        @endif
                    </span>
                @endif
            @else
                <a href="{{ route('register') }}" class="text-white"><i class="fas fa-store mr-1"></i> Retailer / Wholesaler Signup</a>
            @endauth
        </div>
    </div>
</div>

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
                    <a href="{{ route('order.categories') }}" class="{{ request()->routeIs('order.categories', 'collections.show') ? 'active' : '' }}">Order Now</a>
                    <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}">Products</a>
                    <a href="{{ route('home') }}#retailer-wholesale">Wholesale</a>
                    <a href="{{ route('home') }}#contact-footer">Contact</a>
                </nav>
            </div>

            <!-- Center: Horizontally Centered Brand Logo -->
            <a href="{{ route('home') }}" class="shv-brand">
                @if(!empty($siteLogo))
                    <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}">
                @else
                    <span>{{ $siteName }}<sup>&reg;</sup></span>
                @endif
            </a>

            <!-- Right: Search, Account & Cart -->
            <div class="shv-actions">
                <form action="{{ route('products.index') }}" method="GET" class="shv-search-wrap">
                    <input
                        type="text"
                        name="q"
                        id="shvDesktopSearchInput"
                        value="{{ request('q') }}"
                        class="shv-search-input"
                        placeholder="Search products, SKU..."
                        autocomplete="off"
                        data-suggestions-url="{{ route('products.suggestions') }}"
                    >
                    <button type="submit" class="shv-search-btn" aria-label="Search"><i class="fas fa-search"></i></button>
                    <div id="shvSearchDropdown" class="shv-search-dropdown"></div>
                </form>

                <button type="button" id="shvMobileSearchToggle" class="shv-icon-btn shv-mobile-search-trigger" aria-label="Search">
                    <i class="fas fa-search"></i>
                </button>

                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.dashboard') }}" class="shv-account-pill">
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
            <input type="text" name="q" value="{{ request('q') }}" class="form-control rounded-pill" placeholder="Search products or SKU...">
            <button type="submit" class="shv-btn-red px-3 py-2"><i class="fas fa-search"></i></button>
        </form>
    </div>
</header>

<!-- Mobile Slide-Out Drawer -->
<div id="shvDrawerBackdrop" class="shv-drawer-backdrop"></div>
<aside id="shvMobileDrawer" class="shv-drawer" aria-label="Mobile Menu">
    <div class="d-flex align-items-center justify-content-between p-3 border-bottom">
        @if(!empty($siteLogo))
            <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}" style="max-height: 34px; width: auto;">
        @else
            <span class="shv-brand" style="font-size: 24px;">{{ $siteName }}<sup>&reg;</sup></span>
        @endif
        <button type="button" id="shvCloseDrawer" class="shv-icon-btn"><i class="fas fa-times"></i></button>
    </div>
    <div class="p-3">
        @auth
            <div class="p-3 mb-3 rounded" style="background: var(--shv-red-soft); border: 1px solid var(--shv-red-border);">
                <div class="font-weight-bold">{{ auth()->user()->name }}</div>
                <div class="small text-muted">{{ auth()->user()->shop_name ?? auth()->user()->mobile ?? auth()->user()->email }}</div>
                <div class="mt-2 d-flex flex-wrap" style="gap: 6px;">
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('account.dashboard') }}" class="btn btn-sm btn-danger">My Account</a>
                    <form action="{{ route('logout') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Logout</button>
                    </form>
                </div>
            </div>
        @else
            <div class="d-flex mb-3" style="gap: 8px;">
                <a href="{{ route('login') }}" class="shv-btn-red flex-fill py-2">Login</a>
                <a href="{{ route('register') }}" class="shv-btn-outline flex-fill py-2">Register</a>
            </div>
        @endauth

        <ul class="list-unstyled mb-3">
            <li class="mb-2"><a href="{{ route('home') }}" class="d-block py-2 font-weight-bold border-bottom">Home</a></li>
            <li class="mb-2"><a href="{{ route('products.index') }}" class="d-block py-2 font-weight-bold border-bottom">All Products</a></li>
            <li class="mb-2"><a href="{{ route('products.index', ['new_launches' => 1]) }}" class="d-block py-2 font-weight-bold border-bottom">New Launches</a></li>
            <li class="mb-2"><a href="{{ route('cart.index') }}" class="d-block py-2 font-weight-bold border-bottom">Order Cart ({{ $cartItemCount ?? 0 }})</a></li>
        </ul>

        <div class="small font-weight-bold text-uppercase text-muted mb-2">Categories</div>
        <ul class="list-unstyled">
            @foreach($navCategories ?? [] as $cat)
                <li class="mb-1">
                    <a href="{{ route('categories.show', $cat->slug) }}" class="d-block py-1 text-dark">{{ $cat->name }}</a>
                </li>
            @endforeach
        </ul>
    </div>
</aside>

<!-- Flash Notifications -->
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

<main>
    @yield('content')
</main>

<!-- Footer -->
<footer id="contact-footer" class="shv-footer">
    <div class="shv-container">
        <div class="shv-footer-grid">
            <div>
                @if(!empty($siteLogo))
                    <div class="d-inline-block bg-white rounded px-3 py-2 mb-3">
                        <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}" style="max-height: 36px; width: auto;">
                    </div>
                @else
                    <div class="shv-brand text-white mb-2" style="font-size: 28px;">{{ $siteName }}<sup>&reg;</sup></div>
                @endif
                <p class="small mb-3" style="color: #9CA3AF;">{{ $siteSettings['footer_about'] ?? '' }}</p>
                <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
                    @if(!empty($whatsappNumber))
                        <a href="{{ $whatsappHref }}" target="_blank" rel="noopener" class="btn btn-sm btn-success rounded-pill px-3">
                            <i class="fab fa-whatsapp mr-1"></i> WhatsApp
                        </a>
                    @endif
                    @if(!empty($whatsappChannelHref))
                        <a href="{{ $whatsappChannelHref }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            <i class="fab fa-whatsapp mr-1"></i> Channel
                        </a>
                    @endif
                    @if(!empty($instagramHref))
                        <a href="{{ $instagramHref }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-pill px-3">
                            <i class="fab fa-instagram mr-1"></i> Instagram
                        </a>
                    @endif
                </div>
            </div>

            <div>
                <h4>Quick Links</h4>
                <ul class="shv-footer-links">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('products.index') }}">All Products</a></li>
                    <li><a href="{{ route('products.index', ['new_launches' => 1]) }}">New Launches</a></li>
                    <li><a href="{{ route('cart.index') }}">Order Cart</a></li>
                    <li><a href="{{ route('login') }}">Retailer / Wholesaler Login</a></li>
                    <li><a href="{{ route('register') }}">Create Account</a></li>
                </ul>
            </div>

            <div>
                <h4>Categories</h4>
                <ul class="shv-footer-links">
                    @foreach(($navCategories ?? collect())->take(7) as $cat)
                        <li><a href="{{ route('categories.show', $cat->slug) }}">{{ $cat->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h4>Contact Us</h4>
                <ul class="shv-footer-links" style="color: #D1D5DB;">
                    @if(!empty($siteSettings['contact_address']))
                        <li><i class="fas fa-map-marker-alt text-danger mr-2"></i>{{ $siteSettings['contact_address'] }}</li>
                    @endif
                    @if(!empty($siteSettings['contact_phone']))
                        <li><i class="fas fa-phone-alt text-danger mr-2"></i>{{ $siteSettings['contact_phone'] }}</li>
                    @endif
                    @if(!empty($siteSettings['contact_email']))
                        <li><i class="fas fa-envelope text-danger mr-2"></i>{{ $siteSettings['contact_email'] }}</li>
                    @endif
                    @if(!empty($siteSettings['business_hours']))
                        <li><i class="far fa-clock text-danger mr-2"></i>{{ $siteSettings['business_hours'] }}</li>
                    @endif
                    @if(!empty($siteSettings['gst_info']))
                        <li class="small text-muted">{{ $siteSettings['gst_info'] }}</li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="border-top border-secondary mt-4 pt-3 d-flex flex-wrap justify-content-between align-items-center small" style="color: #9CA3AF; gap: 10px;">
            <div>&copy; {{ date('Y') }} {{ $siteName }} Mobile Accessories. All Rights Reserved.</div>
            <div>Retailer &amp; Wholesaler Ordering Platform</div>
        </div>
    </div>
</footer>

@if($showFloating)
    <div class="shv-floating-social">
        @if(!empty($whatsappNumber))
            <a href="{{ $whatsappHref }}" target="_blank" rel="noopener" class="shv-float-btn shv-float-wa" title="Chat on WhatsApp" aria-label="Chat on WhatsApp">
                <i class="fab fa-whatsapp"></i>
            </a>
        @endif
        @if(!empty($instagramHref))
            <a href="{{ $instagramHref }}" target="_blank" rel="noopener" class="shv-float-btn shv-float-ig" title="Follow on Instagram" aria-label="Follow on Instagram">
                <i class="fab fa-instagram"></i>
            </a>
        @endif
    </div>
@endif

<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/shivams.js') }}?v={{ file_exists(public_path('js/shivams.js')) ? filemtime(public_path('js/shivams.js')) : '20261201' }}"></script>
@stack('scripts')
</body>
</html>
