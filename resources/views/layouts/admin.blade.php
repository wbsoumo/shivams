<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') — {{ $siteSettings['site_name'] ?? "Shivam's" }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/adminlte.min.css') }}">
    <style>
        :root {
            --shv-red: #D91E2A;
            --shv-red-dark: #B51620;
            --shv-purple: #5B21B6;
        }
        .brand-link {
            background-color: #FFFFFF !important;
            color: var(--shv-red) !important;
            border-bottom: 2px solid var(--shv-red) !important;
        }
        .main-sidebar {
            background-color: #FFFFFF !important;
            border-right: 1px solid #E5E7EB;
        }
        .sidebar-light-danger .nav-sidebar > .nav-item > .nav-link.active {
            background-color: var(--shv-red) !important;
            color: #FFFFFF !important;
            box-shadow: 0 2px 6px rgba(217, 30, 42, 0.25);
        }
        .nav-sidebar .nav-header {
            color: #6B7280;
            font-weight: 700;
            font-size: 11px;
            letter-spacing: 0.05em;
        }
        .btn-shivam {
            background-color: var(--shv-red);
            border-color: var(--shv-red);
            color: #FFFFFF;
        }
        .btn-shivam:hover {
            background-color: var(--shv-red-dark);
            border-color: var(--shv-red-dark);
            color: #FFFFFF;
        }
        .badge-purple {
            background-color: var(--shv-purple);
            color: #FFFFFF;
        }
        .card-shivam {
            border-top: 3px solid var(--shv-red);
        }
    </style>
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light border-bottom">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="{{ route('home') }}" target="_blank" class="nav-link text-danger font-weight-bold">
                    <i class="fas fa-external-link-alt mr-1"></i> View Website
                </a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto align-items-center">
            @if(($pendingReviewsCount ?? 0) > 0)
                <li class="nav-item mr-2">
                    <a href="{{ route('admin.imports.pending') }}" class="btn btn-sm btn-warning font-weight-bold">
                        <i class="fas fa-clock mr-1"></i> {{ $pendingReviewsCount }} Pending Review
                    </a>
                </li>
            @endif
            <li class="nav-item dropdown">
                <a class="nav-link font-weight-bold" data-toggle="dropdown" href="#">
                    <i class="fas fa-user-circle text-danger mr-1"></i> {{ auth()->user()->name ?? 'Admin' }}
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <a href="{{ route('admin.cms.settings') }}" class="dropdown-item">
                        <i class="fas fa-cog mr-2"></i> Site Settings
                    </a>
                    <div class="dropdown-divider"></div>
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
                        </button>
                    </form>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar -->
    <aside class="main-sidebar sidebar-light-danger elevation-2">
        <a href="{{ route('admin.dashboard') }}" class="brand-link text-center py-2">
            @if(!empty($siteSettings['site_logo']))
                <img src="{{ asset(ltrim($siteSettings['site_logo'], '/')) }}" alt="{{ $siteSettings['site_name'] ?? "Shivam's" }}" style="max-height: 32px; width: auto; vertical-align: middle;">
            @else
                <span class="brand-text font-weight-bold" style="font-style: italic; font-size: 22px; color: #D91E2A;">
                    {{ $siteSettings['site_name'] ?? "Shivam's" }} <small class="text-muted" style="font-style: normal; font-size: 11px;">ADMIN</small>
                </span>
            @endif
        </a>

        <div class="sidebar">
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <li class="nav-header">CATALOG &amp; BULK IMPORTS</li>
                    <li class="nav-item">
                        <a href="{{ route('admin.products.index') }}" class="nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-box"></i>
                            <p>Products</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.categories.index') }}" class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-th-large"></i>
                            <p>Categories</p>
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
                            <p>
                                Pending Review
                                @if(($pendingReviewsCount ?? 0) > 0)
                                    <span class="badge badge-warning right">{{ $pendingReviewsCount }}</span>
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
                            <p>Product Update Logs</p>
                        </a>
                    </li>

                    <li class="nav-header">SALES &amp; CUSTOMERS</li>
                    <li class="nav-item">
                        <a href="{{ route('admin.orders.index') }}" class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-shopping-bag"></i>
                            <p>
                                Orders &amp; PDFs
                                @if(($pendingOrdersCount ?? 0) > 0)
                                    <span class="badge badge-danger right">{{ $pendingOrdersCount }}</span>
                                @endif
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.customers.index') }}" class="nav-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users"></i>
                            <p>
                                Customers &amp; Access
                                @if(($priceRequestsCount ?? 0) > 0)
                                    <span class="badge badge-purple right">{{ $priceRequestsCount }}</span>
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

                    <li class="nav-header">WEBSITE CONTENT &amp; REELS</li>
                    <li class="nav-item">
                        <a href="{{ route('admin.media.index') }}" class="nav-link {{ request()->routeIs('admin.media.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-photo-video"></i>
                            <p>Media Gallery</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.reels.index') }}" class="nav-link {{ request()->routeIs('admin.reels.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-video"></i>
                            <p>Reels Section</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.cms.banners') }}" class="nav-link {{ request()->routeIs('admin.cms.banners*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-images"></i>
                            <p>Hero Banners</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.cms.sections') }}" class="nav-link {{ request()->routeIs('admin.cms.sections*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-layer-group"></i>
                            <p>Homepage Sections</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.cms.settings') }}" class="nav-link {{ request()->routeIs('admin.cms.settings*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-sliders-h"></i>
                            <p>Settings &amp; Social Links</p>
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
                <div class="row mb-2 align-items-center">
                    <div class="col-sm-6">
                        <h1 class="m-0 font-weight-bold" style="font-size: 22px;">@yield('page_title', 'Dashboard')</h1>
                    </div>
                    <div class="col-sm-6 text-sm-right">
                        @yield('page_actions')
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                @endif
                @if(session('info'))
                    <div class="alert alert-info alert-dismissible fade show">
                        <i class="fas fa-info-circle mr-1"></i> {{ session('info') }}
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                @endif

                @yield('content')
            </div>
        </section>
    </div>

    <footer class="main-footer small">
        <strong>&copy; {{ date('Y') }} {{ $siteSettings['site_name'] ?? "Shivam's" }}</strong> — AdminLTE 3 Control Panel.
        <div class="float-right d-none d-sm-inline-block">
            <b>Laravel</b> {{ app()->version() }}
        </div>
    </footer>
</div>

<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/adminlte/js/adminlte.min.js') }}"></script>
@include('admin.partials.media-picker-modal')
@stack('scripts')
</body>
</html>
