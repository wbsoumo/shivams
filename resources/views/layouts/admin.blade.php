<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') — {{ $siteSettings['site_name'] ?? "Shivam's" }}</title>
    @if(!empty($siteSettings['site_favicon']))
        <link rel="icon" href="{{ asset(ltrim($siteSettings['site_favicon'], '/')) }}">
        <link rel="shortcut icon" href="{{ asset(ltrim($siteSettings['site_favicon'], '/')) }}">
    @endif
    @if(!empty($siteSettings['site_apple_icon']))
        <link rel="apple-touch-icon" href="{{ asset(ltrim($siteSettings['site_apple_icon'], '/')) }}">
    @endif
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-premium.css') }}">
    <style>
        .shv-admin-live-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 999px;
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
            font-size: 12.5px;
            font-weight: 700;
            white-space: nowrap;
        }
        .shv-live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10B981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: shvLivePulse 1.8s infinite;
            flex-shrink: 0;
        }
        @keyframes shvLivePulse {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }
    </style>
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <!-- Top Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav align-items-center">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Toggle Menu">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
            <li class="nav-item d-none d-sm-inline-block ml-1">
                <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-light border text-dark">
                    <i class="fas fa-external-link-alt text-danger"></i>
                    <span>View Live Storefront</span>
                </a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto align-items-center" style="gap: 8px;">
            <li class="nav-item">
                <a href="{{ route('admin.analytics.index') }}" class="shv-admin-live-pill" style="text-decoration: none;" title="Live unique visitors active on website (last 3 mins) — Open Analytics">
                    <span class="shv-live-dot" aria-hidden="true"></span>
                    <span class="d-none d-sm-inline">Live Visitors:</span>
                    <span class="d-inline d-sm-none">Live:</span>
                    <strong id="shvLiveVisitorsCount" class="tabular-nums">{{ (int) ($liveVisitorsCount ?? 0) }}</strong>
                </a>
            </li>
            @if(($pendingReviewsCount ?? 0) > 0)
                <li class="nav-item">
                    <a href="{{ route('admin.imports.pending') }}" class="btn btn-sm badge-soft-warning">
                        <i class="fas fa-clock"></i>
                        <span>{{ $pendingReviewsCount }} Pending Review</span>
                    </a>
                </li>
            @endif
            @if(($priceRequestsCount ?? 0) > 0)
                <li class="nav-item d-none d-md-inline-block">
                    <a href="{{ route('admin.customers.index', ['filter' => 'price_pending']) }}" class="btn btn-sm btn-purple-soft">
                        <i class="fas fa-key"></i>
                        <span>{{ $priceRequestsCount }} Price Request</span>
                    </a>
                </li>
            @endif
            <li class="nav-item dropdown">
                <a class="nav-link d-flex align-items-center px-2 py-1 rounded border bg-light" data-toggle="dropdown" href="#" style="gap: 8px;">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white font-weight-bold" style="width: 28px; height: 28px; background: #D91E2A; font-size: 12px;">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </span>
                    <span class="font-weight-bold text-dark d-none d-sm-inline" style="font-size: 13px;">{{ auth()->user()->name ?? 'Admin' }}</span>
                    <i class="fas fa-chevron-down text-muted" style="font-size: 10px;"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right shadow-sm border">
                    <div class="dropdown-header small text-muted">Administrator</div>
                    <a href="{{ route('admin.cms.settings') }}" class="dropdown-item small">
                        <i class="fas fa-sliders-h mr-2 text-muted"></i> Website Settings
                    </a>
                    <div class="dropdown-divider"></div>
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item small text-danger font-weight-bold">
                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
                        </button>
                    </form>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar -->
    <aside class="main-sidebar sidebar-light-danger">
        <a href="{{ route('admin.dashboard') }}" class="brand-link">
            @if(!empty($siteSettings['site_logo']))
                <img src="{{ asset(ltrim($siteSettings['site_logo'], '/')) }}" alt="{{ $siteSettings['site_name'] ?? "Shivam's" }}">
            @else
                <span class="brand-text font-weight-bold" style="font-style: italic; font-size: 22px; color: #D91E2A;">
                    {{ $siteSettings['site_name'] ?? "Shivam's" }} <small class="text-muted" style="font-style: normal; font-size: 11px;">ADMIN</small>
                </span>
            @endif
        </a>

        <div class="sidebar">
            <nav class="mt-2 pb-4">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-th-large"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.analytics.index') }}" class="nav-link {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-chart-line"></i>
                            <p>Analytics &amp; Map</p>
                        </a>
                    </li>

                    <li class="nav-header">CATALOG &amp; BULK IMPORTS</li>
                    <li class="nav-item">
                        <a href="{{ route('admin.products.index') }}" class="nav-link {{ request()->routeIs('admin.products.*') && ! request()->routeIs('admin.products.arrange') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-box"></i>
                            <p>Products</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.products.arrange') }}" class="nav-link {{ request()->routeIs('admin.products.arrange*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-grip-vertical"></i>
                            <p>Arrange Products</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.categories.index') }}" class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-layer-group"></i>
                            <p>Categories</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.price-control.index') }}" class="nav-link {{ request()->routeIs('admin.price-control.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tags"></i>
                            <p>Price Control (ON/OFF)</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.imports.index') }}" class="nav-link {{ request()->routeIs('admin.imports.index', 'admin.imports.preview') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-file-excel"></i>
                            <p>Bulk Upload / Price List</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.imports.pending') }}" class="nav-link {{ request()->routeIs('admin.imports.pending') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tasks"></i>
                            <p class="d-flex align-items-center justify-content-between w-100">
                                <span>Pending Review</span>
                                @if(($pendingReviewsCount ?? 0) > 0)
                                    <span class="badge badge-soft-warning">{{ $pendingReviewsCount }}</span>
                                @endif
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.imports.history') }}" class="nav-link {{ request()->routeIs('admin.imports.history', 'admin.imports.batch.show') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-history"></i>
                            <p>Import History &amp; Backup</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.imports.logs') }}" class="nav-link {{ request()->routeIs('admin.imports.logs') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-clipboard-list"></i>
                            <p>Update Audit Logs</p>
                        </a>
                    </li>

                    <li class="nav-header">ORDERS &amp; CUSTOMERS</li>
                    <li class="nav-item">
                        <a href="{{ route('admin.orders.index') }}" class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-shopping-bag"></i>
                            <p class="d-flex align-items-center justify-content-between w-100">
                                <span>Orders &amp; PDFs</span>
                                @if(($pendingOrdersCount ?? 0) > 0)
                                    <span class="badge badge-soft-danger">{{ $pendingOrdersCount }}</span>
                                @endif
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.customers.index') }}" class="nav-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users"></i>
                            <p class="d-flex align-items-center justify-content-between w-100">
                                <span>Customers &amp; Access</span>
                                @if(($priceRequestsCount ?? 0) > 0)
                                    <span class="badge badge-soft-purple">{{ $priceRequestsCount }}</span>
                                @endif
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.cms.inquiries') }}" class="nav-link {{ request()->routeIs('admin.cms.inquiries*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-handshake"></i>
                            <p>Wholesale Inquiries</p>
                        </a>
                    </li>

                    <li class="nav-header">CONTENT &amp; MEDIA</li>
                    <li class="nav-item">
                        <a href="{{ route('admin.media.index') }}" class="nav-link {{ request()->routeIs('admin.media.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-images"></i>
                            <p>Media Gallery</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.reels.index') }}" class="nav-link {{ request()->routeIs('admin.reels.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-video"></i>
                            <p>Reels Showcase</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.cms.banners') }}" class="nav-link {{ request()->routeIs('admin.cms.banners*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-photo-video"></i>
                            <p>Hero Banners</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.cms.sections') }}" class="nav-link {{ request()->routeIs('admin.cms.sections*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-sliders-h"></i>
                            <p>Homepage Sections</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.cms.settings') }}" class="nav-link {{ request()->routeIs('admin.cms.settings*') && request('tab') !== 'seo' ? 'active' : '' }}">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>Site Settings</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.cms.settings', ['tab' => 'seo']) }}" class="nav-link {{ request()->routeIs('admin.cms.settings*') && request('tab') === 'seo' ? 'active' : '' }}">
                            <i class="nav-icon fas fa-search-location"></i>
                            <p>Meta Data &amp; SEO</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
                    <div>
                        <h1 class="m-0">@yield('page_title', 'Dashboard')</h1>
                        @hasSection('page_subtitle')
                            <p class="text-muted small mb-0 mt-1">@yield('page_subtitle')</p>
                        @endif
                    </div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                        @yield('page_actions')
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm">
                        <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm">
                        <i class="fas fa-exclamation-triangle mr-2"></i> {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                @endif
                @if(session('info'))
                    <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm">
                        <i class="fas fa-info-circle mr-2"></i> {{ session('info') }}
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                @endif

                @yield('content')
            </div>
        </section>
    </div>

    <footer class="main-footer small d-flex justify-content-between align-items-center">
        <span><strong>&copy; {{ date('Y') }} {{ $siteSettings['site_name'] ?? "Shivam's" }}</strong> &mdash; Admin Control Center</span>
        <span class="d-none d-sm-inline">Laravel {{ app()->version() }}</span>
    </footer>
</div>

<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/adminlte/js/adminlte.min.js') }}"></script>
@include('admin.partials.media-picker-modal')
<script>
    (function () {
        const countEl = document.getElementById('shvLiveVisitorsCount');
        const liveUrl = @json(route('admin.live-visitors', [], false));
        if (!countEl || !liveUrl) return;

        async function refreshLiveVisitors() {
            if (document.visibilityState && document.visibilityState !== 'visible') return;
            try {
                const res = await fetch(liveUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (typeof data.count === 'number') {
                    countEl.textContent = String(data.count);
                }
            } catch (e) {}
        }

        setInterval(refreshLiveVisitors, 10000);
    })();
</script>
@stack('scripts')
</body>
</html>
