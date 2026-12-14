@extends('layouts.admin')

@section('title', 'Website Settings, Social Links & SEO Meta Data')
@section('page_title', 'Website Settings & Meta Data')
@section('page_subtitle', 'Manage brand identity, pricing rules, WhatsApp/X social previews, favicon, sitemap & full SEO configuration')

@php
    $activeTab = request('tab', old('active_tab', 'general')) === 'seo' ? 'seo' : 'general';
    $siteNameVal = old('site_name', $settings['site_name'] ?? "Shivam's");
    $defaultSeoTitle = old('seo_meta_title', $settings['seo_meta_title'] ?? ($siteNameVal.' — Mobile Accessories Wholesale & Retail Ordering'));
    $defaultSeoDesc = old('seo_meta_description', $settings['seo_meta_description'] ?? ($settings['footer_about'] ?? "Shivam's is a trusted Indian mobile accessories brand offering chargers, cables, earphones, neckbands, earbuds, and wholesale ordering nationwide."));
    $sitemapUrl = url('/sitemap.xml');
    $robotsUrl = url('/robots.txt');
    $ogImgPath = old('selected_og_image', $settings['og_image'] ?? '');
    $twitterImgPath = old('selected_twitter_image', $settings['twitter_image'] ?? '');
    $faviconPath = old('selected_favicon', $settings['site_favicon'] ?? '');
    $appleIconPath = old('selected_apple_icon', $settings['site_apple_icon'] ?? '');
    $themeColor = old('seo_theme_color', $settings['seo_theme_color'] ?? '#D91E2A') ?: '#D91E2A';
@endphp

@section('content')
    <form action="{{ route('admin.cms.settings.update') }}" method="POST" enctype="multipart/form-data" id="siteSettingsForm">
        @csrf
        <input type="hidden" name="active_tab" id="settingsActiveTab" value="{{ $activeTab }}">

        <!-- Top Navigation Pills + Quick Save -->
        <div class="card mb-3">
            <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between" style="gap: 10px;">
                <ul class="nav nav-pills" id="settingsNavTabs" role="tablist" style="gap: 6px;">
                    <li class="nav-item">
                        <a class="nav-link {{ $activeTab === 'general' ? 'active' : '' }}" id="tab-general-link" data-toggle="pill" href="#tab-general" role="tab">
                            <i class="fas fa-sliders-h mr-1"></i> General &amp; Store Rules
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $activeTab === 'seo' ? 'active' : '' }}" id="tab-seo-link" data-toggle="pill" href="#tab-seo" role="tab">
                            <i class="fas fa-globe mr-1"></i> Meta Data &amp; SEO Settings
                            <span class="badge badge-danger ml-1">WhatsApp / X / Sitemap</span>
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a href="{{ $sitemapUrl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-sitemap mr-1"></i> View Sitemap
                    </a>
                    <button type="submit" class="btn btn-sm btn-shivam font-weight-bold px-3">
                        <i class="fas fa-save mr-1"></i> Save All Settings
                    </button>
                </div>
            </div>
        </div>

        <div class="tab-content" id="settingsTabContent">
            <!-- TAB 1: GENERAL & STORE SETTINGS -->
            <div class="tab-pane fade {{ $activeTab === 'general' ? 'show active' : '' }}" id="tab-general" role="tabpanel">
                <div class="row">
                    <!-- Left Main Column (8 cols) -->
                    <div class="col-lg-8">
                        <!-- Branding Card -->
                        <div class="card">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-tag text-danger"></i> Brand Identity</h3></div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Website Name *</label>
                                        <input type="text" name="site_name" id="inputSiteName" class="form-control" required value="{{ $siteNameVal }}">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Brand Tagline</label>
                                        <input type="text" name="site_tagline" class="form-control" value="{{ old('site_tagline', $settings['site_tagline'] ?? '') }}">
                                    </div>
                                    <div class="col-md-8 form-group mb-0">
                                        <label>Footer About Summary</label>
                                        <textarea name="footer_about" rows="2" class="form-control">{{ old('footer_about', $settings['footer_about'] ?? '') }}</textarea>
                                    </div>
                                    <div class="col-md-4 form-group mb-0">
                                        <label>Category Loop Speed (px/sec)</label>
                                        <input type="number" name="category_scroll_speed" min="0" max="120" step="1" class="form-control tabular-nums" value="{{ old('category_scroll_speed', $settings['category_scroll_speed'] ?? '22') }}">
                                        <div class="small text-muted mt-1">0 = Manual, 10–25 = Slow Loop, 40+ = Fast</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Price Visibility Card -->
                        <div class="card">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-lock" style="color: #5B21B6;"></i> Price Visibility &amp; Ordering Rules</h3></div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-9 form-group">
                                        <label>Global Price Visibility Mode *</label>
                                        @php $mode = old('price_visibility_mode', $settings['price_visibility_mode'] ?? 'category_toggle'); @endphp
                                        <select name="price_visibility_mode" class="form-control">
                                            <option value="category_toggle" {{ $mode === 'category_toggle' ? 'selected' : '' }}>Per-Category ON/OFF Control (All Accessories / Running Schemes / Battery)</option>
                                            <option value="approved_only" {{ $mode === 'approved_only' ? 'selected' : '' }}>Only Approved Customers (Hidden from guests &amp; unapproved accounts)</option>
                                            <option value="logged_in_only" {{ $mode === 'logged_in_only' ? 'selected' : '' }}>Any Logged-In Customer</option>
                                            <option value="hidden_all" {{ $mode === 'hidden_all' ? 'selected' : '' }}>Hide Prices From All Customers (Allow Orders Without Prices)</option>
                                            <option value="public" {{ $mode === 'public' ? 'selected' : '' }}>Publicly Visible to All Visitors</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Currency *</label>
                                        <input type="text" name="currency_symbol" class="form-control" required value="{{ old('currency_symbol', $settings['currency_symbol'] ?? '₹') }}">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>WP / RP Price Display System</label>
                                        @php $sysTierMode = old('system_price_tier_mode', $settings['system_price_tier_mode'] ?? 'per_customer'); @endphp
                                        <select name="system_price_tier_mode" class="form-control">
                                            <option value="per_customer" {{ $sysTierMode === 'per_customer' ? 'selected' : '' }}>Per-Customer Permission (WP / RP / Both + Guest Default)</option>
                                            <option value="both" {{ $sysTierMode === 'both' ? 'selected' : '' }}>System-Wide: Show Both WP &amp; RP [WP (RP)]</option>
                                            <option value="wp" {{ $sysTierMode === 'wp' ? 'selected' : '' }}>System-Wide: Show Wholesale Price (WP) Only</option>
                                            <option value="rp" {{ $sysTierMode === 'rp' ? 'selected' : '' }}>System-Wide: Show Retail Price (RP) Only</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Default Tier (Guests &amp; Default Customers)</label>
                                        @php $defTier = old('default_price_tier', $settings['default_price_tier'] ?? 'both'); @endphp
                                        <select name="default_price_tier" class="form-control">
                                            <option value="both" {{ $defTier === 'both' ? 'selected' : '' }}>Both WP &amp; RP [Wholesale (RP: Retail)]</option>
                                            <option value="wp" {{ $defTier === 'wp' ? 'selected' : '' }}>Wholesale Price (WP) Only</option>
                                            <option value="rp" {{ $defTier === 'rp' ? 'selected' : '' }}>Retail Price (RP) Only</option>
                                        </select>
                                    </div>
                                    <div class="col-md-12 form-group">
                                        <label>Stock Quantity Visibility (<code>In Stock (Qty)</code>)</label>
                                        @php $stockVisMode = old('stock_visibility_mode', $settings['stock_visibility_mode'] ?? 'approved_only'); @endphp
                                        <select name="stock_visibility_mode" class="form-control">
                                            <option value="approved_only" {{ $stockVisMode === 'approved_only' ? 'selected' : '' }}>Only Approved Customers (Default — Admin enables Stock Access per customer)</option>
                                            <option value="logged_in_only" {{ $stockVisMode === 'logged_in_only' ? 'selected' : '' }}>Any Logged-In Customer</option>
                                            <option value="public" {{ $stockVisMode === 'public' ? 'selected' : '' }}>Publicly Visible to All Visitors</option>
                                        </select>
                                    </div>
                                    <div class="col-12 mb-3">
                                        <div class="custom-control custom-switch mb-2">
                                            <input class="custom-control-input" type="checkbox" id="allow_orders" name="allow_orders_without_price_access" value="1" {{ ($settings['allow_orders_without_price_access'] ?? '1') === '1' ? 'checked' : '' }}>
                                            <label class="custom-control-label font-weight-bold" for="allow_orders">
                                                Allow registered customers to place orders even when prices are hidden
                                            </label>
                                        </div>
                                        <input type="hidden" name="moq_toggle_submitted" value="1">
                                        <div class="custom-control custom-switch">
                                            <input class="custom-control-input" type="checkbox" id="moq_required" name="moq_required" value="1" {{ ($settings['moq_required'] ?? '1') === '1' ? 'checked' : '' }}>
                                            <label class="custom-control-label font-weight-bold" for="moq_required">
                                                Require Minimum Order Quantity (MOQ) on Product Cards, Detail Page &amp; Cart
                                            </label>
                                            <div class="small text-muted">When ON, MOQ quantity selector &amp; rules show beside Add to Cart and in Cart. When OFF, customers can order starting from 1 pc cleanly.</div>
                                        </div>
                                    </div>
                                    <div class="col-md-8 form-group mb-md-0 d-flex align-items-center">
                                        <div class="custom-control custom-switch">
                                            <input class="custom-control-input" type="checkbox" id="gst_enabled" name="gst_enabled" value="1" {{ ($settings['gst_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                                            <label class="custom-control-label font-weight-bold" for="gst_enabled">
                                                Enable GST Billing Option on Orders &amp; PDFs
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4 form-group mb-0">
                                        <label>Default GST (%) for New Orders</label>
                                        <input type="number" step="0.01" min="0" max="100" name="default_gst_percent" class="form-control" value="{{ old('default_gst_percent', $settings['default_gst_percent'] ?? '0') }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information Card -->
                        <div class="card">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-map-marker-alt text-danger"></i> Contact &amp; Footer Information</h3></div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Contact Phone</label>
                                        <input type="text" name="contact_phone" class="form-control tabular-nums" value="{{ old('contact_phone', $settings['contact_phone'] ?? '') }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Contact Email</label>
                                        <input type="email" name="contact_email" class="form-control" value="{{ old('contact_email', $settings['contact_email'] ?? '') }}">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Business Hours</label>
                                        <input type="text" name="business_hours" class="form-control" value="{{ old('business_hours', $settings['business_hours'] ?? '') }}">
                                    </div>
                                    <div class="col-md-6 form-group mb-md-0">
                                        <label>Shop / Warehouse Address</label>
                                        <input type="text" name="contact_address" class="form-control" value="{{ old('contact_address', $settings['contact_address'] ?? '') }}">
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label>GST / Business Info Line</label>
                                        <input type="text" name="gst_info" class="form-control" value="{{ old('gst_info', $settings['gst_info'] ?? '') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Sidebar Column (4 cols) -->
                    <div class="col-lg-4">
                        <!-- Logo Card -->
                        <div class="card">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-image text-danger"></i> Official Brand Logo</h3></div>
                            <div class="card-body">
                                <input type="hidden" id="settingsSelectedLogo" name="selected_logo" value="{{ old('selected_logo', $settings['site_logo'] ?? '') }}">

                                <div class="text-center p-3 mb-3 rounded bg-light border">
                                    <img id="settingsLogoPreview" src="{{ !empty($settings['site_logo']) ? asset(ltrim($settings['site_logo'], '/')) : '' }}" alt="Logo" class="{{ !empty($settings['site_logo']) ? '' : 'd-none' }}" style="max-height: 60px; max-width: 100%; object-fit: contain;">
                                    @if(empty($settings['site_logo']))
                                        <span class="text-muted small">No custom logo uploaded</span>
                                    @endif
                                </div>

                                <button type="button" class="btn btn-sm btn-shivam btn-block mb-2" data-media-picker="1" data-mode="single" data-folder="settings" data-target-input="#settingsSelectedLogo" data-target-preview="#settingsLogoPreview">
                                    <i class="fas fa-images"></i> Choose or Upload Logo
                                </button>

                                <div class="shv-upload-box">
                                    <label class="small font-weight-bold mb-1">Or direct upload:</label>
                                    <input type="file" name="site_logo" class="form-control-file" accept="image/*">
                                </div>

                                @if(!empty($settings['site_logo']))
                                    <div class="custom-control custom-checkbox mt-2">
                                        <input type="checkbox" class="custom-control-input" id="remove_logo" name="remove_logo" value="1">
                                        <label class="custom-control-label small text-danger" for="remove_logo">Reset to text wordmark</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Social Links Card -->
                        <div class="card">
                            <div class="card-header"><h3 class="card-title"><i class="fab fa-whatsapp text-success"></i> WhatsApp &amp; Instagram</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Official WhatsApp Number</label>
                                    <input type="text" name="whatsapp_number" class="form-control tabular-nums" value="{{ old('whatsapp_number', $settings['whatsapp_number'] ?? '') }}" placeholder="918987017699">
                                </div>
                                <div class="form-group">
                                    <label>WhatsApp Channel / Profile URL</label>
                                    <input type="url" name="whatsapp_channel_url" class="form-control" value="{{ old('whatsapp_channel_url', $settings['whatsapp_channel_url'] ?? '') }}" placeholder="https://whatsapp.com/channel/...">
                                </div>
                                <div class="form-group">
                                    <label>Instagram Profile URL</label>
                                    <input type="url" name="instagram_url" class="form-control" value="{{ old('instagram_url', $settings['instagram_url'] ?? '') }}">
                                </div>
                                <div class="form-group">
                                    <label>Default WhatsApp Message</label>
                                    <textarea name="whatsapp_prefill" rows="2" class="form-control">{{ old('whatsapp_prefill', $settings['whatsapp_prefill'] ?? '') }}</textarea>
                                </div>
                                <div class="custom-control custom-switch">
                                    <input class="custom-control-input" type="checkbox" id="float_social" name="show_floating_social" value="1" {{ ($settings['show_floating_social'] ?? '1') === '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold" for="float_social">Show Floating Social Icons</label>
                                </div>
                            </div>
                        </div>

                        <!-- Save Button Card -->
                        <div class="card">
                            <div class="card-body">
                                <button type="submit" class="btn btn-shivam btn-block py-2 font-weight-bold" style="height: 42px;">
                                    <i class="fas fa-save mr-1"></i> Save All Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: META DATA & SEO SETTINGS -->
            <div class="tab-pane fade {{ $activeTab === 'seo' ? 'show active' : '' }}" id="tab-seo" role="tabpanel">
                <input type="hidden" name="seo_toggles_submitted" value="1">
                <div class="row">
                    <!-- Left Column (8 cols): Search Engine + Multi-App Social + Technical SEO -->
                    <div class="col-lg-8">
                        <!-- Card 1: Search Engine Core SEO -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fab fa-google text-danger"></i> Core Search Engine Meta Tags</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8 form-group">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="mb-0">Default Meta Title (Homepage)</label>
                                            <small class="text-muted tabular-nums" id="seoTitleCounter">0 / 60 recommended</small>
                                        </div>
                                        <input type="text" name="seo_meta_title" id="seoMetaTitle" maxlength="180" class="form-control seo-live-input" value="{{ $defaultSeoTitle }}" placeholder="Shivam's — Mobile Accessories Wholesale & Retail Ordering">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Title Suffix (Inner Pages)</label>
                                        <input type="text" name="seo_title_suffix" maxlength="80" class="form-control" value="{{ old('seo_title_suffix', $settings['seo_title_suffix'] ?? $siteNameVal) }}" placeholder="Shivam's">
                                    </div>

                                    <div class="col-12 form-group">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="mb-0">Default Meta Description</label>
                                            <small class="text-muted tabular-nums" id="seoDescCounter">0 / 160 recommended</small>
                                        </div>
                                        <textarea name="seo_meta_description" id="seoMetaDesc" rows="2" maxlength="500" class="form-control seo-live-input" placeholder="Short, compelling business description for Google Search snippets...">{{ $defaultSeoDesc }}</textarea>
                                    </div>

                                    <div class="col-md-8 form-group">
                                        <label>Meta Keywords (Comma-separated)</label>
                                        <input type="text" name="seo_meta_keywords" maxlength="500" class="form-control" value="{{ old('seo_meta_keywords', $settings['seo_meta_keywords'] ?? 'mobile accessories wholesale, fast charger, data cable, neckband, earbuds, keypad charger, shivams') }}" placeholder="mobile accessories, charger wholesale, braided cable...">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Author / Brand Publisher</label>
                                        <input type="text" name="seo_author" maxlength="120" class="form-control" value="{{ old('seo_author', $settings['seo_author'] ?? $siteNameVal) }}">
                                    </div>

                                    <div class="col-md-6 form-group">
                                        <label>Search Engine Indexing (`robots` meta)</label>
                                        @php $robotsMode = old('seo_robots_index', $settings['seo_robots_index'] ?? 'index'); @endphp
                                        <select name="seo_robots_index" class="form-control">
                                            <option value="index" {{ $robotsMode === 'index' ? 'selected' : '' }}>Index &amp; Follow (Allow Google, Bing &amp; Bots — Recommended)</option>
                                            <option value="noindex" {{ $robotsMode === 'noindex' ? 'selected' : '' }}>Noindex &amp; Nofollow (Hide site during maintenance/staging)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Mobile Browser Theme Color</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <input type="color" id="seoThemeColorPicker" value="{{ $themeColor }}" class="form-control p-1" style="width: 46px; height: 38px; cursor: pointer;">
                                            </div>
                                            <input type="text" name="seo_theme_color" id="seoThemeColorText" maxlength="20" class="form-control tabular-nums" value="{{ $themeColor }}" placeholder="#D91E2A">
                                        </div>
                                    </div>

                                    <div class="col-12 pt-2 border-top">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="seo_canonical_enabled" name="seo_canonical_enabled" value="1" {{ ($settings['seo_canonical_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                                                    <label class="custom-control-label font-weight-bold small" for="seo_canonical_enabled">Canonical URLs (`rel="canonical"`)</label>
                                                </div>
                                                <div class="small text-muted">Prevents duplicate URL penalties from filter/sort query params.</div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="seo_schema_enabled" name="seo_schema_enabled" value="1" {{ ($settings['seo_schema_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
                                                    <label class="custom-control-label font-weight-bold small" for="seo_schema_enabled">Schema.org JSON-LD Snippets</label>
                                                </div>
                                                <div class="small text-muted">Outputs Organization, WebSite SearchBox, Breadcrumb &amp; Product schemas.</div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="seo_auto_product_meta" name="seo_auto_product_meta" value="1" {{ ($settings['seo_auto_product_meta'] ?? '1') === '1' ? 'checked' : '' }}>
                                                    <label class="custom-control-label font-weight-bold small" for="seo_auto_product_meta">Auto Product/Category Tags</label>
                                                </div>
                                                <div class="small text-muted">Product links shared on WhatsApp/X use that product's photo &amp; specs.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: App-Specific Share Cards (WhatsApp, Facebook, LinkedIn, Telegram & X/Twitter) -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-share-alt text-danger"></i> App-Specific Metadata (WhatsApp, Facebook, LinkedIn, Telegram &amp; X)</h3>
                            </div>
                            <div class="card-body">
                                <ul class="nav nav-tabs mb-3" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active font-weight-bold" data-toggle="tab" href="#appMetaOpenGraph" role="tab">
                                            <i class="fab fa-whatsapp text-success mr-1"></i> WhatsApp, Facebook, LinkedIn &amp; Telegram (Open Graph)
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link font-weight-bold" data-toggle="tab" href="#appMetaTwitter" role="tab">
                                            <i class="fab fa-twitter text-info mr-1"></i> X (Twitter) Card
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content">
                                    <!-- Open Graph (WhatsApp / FB / Telegram / LinkedIn) -->
                                    <div class="tab-pane fade show active" id="appMetaOpenGraph" role="tabpanel">
                                        <div class="alert alert-light border small py-2 mb-3">
                                            <i class="fab fa-whatsapp text-success mr-1"></i>
                                            <strong>WhatsApp, Facebook, LinkedIn &amp; Telegram</strong> all read Open Graph (<code>og:*</code>) tags. Leave Title or Description blank to automatically inherit your Default Meta Title / Description above.
                                        </div>
                                        <div class="row">
                                            <div class="col-md-8 form-group">
                                                <label>WhatsApp / Open Graph Title (<code>og:title</code>)</label>
                                                <input type="text" name="og_title" id="ogMetaTitle" maxlength="180" class="form-control seo-live-input" value="{{ old('og_title', $settings['og_title'] ?? '') }}" placeholder="Defaults to Meta Title if left blank">
                                            </div>
                                            <div class="col-md-2 form-group">
                                                <label>OG Type</label>
                                                @php $ogType = old('og_type', $settings['og_type'] ?? 'website'); @endphp
                                                <select name="og_type" class="form-control">
                                                    <option value="website" {{ $ogType === 'website' ? 'selected' : '' }}>website</option>
                                                    <option value="business.business" {{ $ogType === 'business.business' ? 'selected' : '' }}>business</option>
                                                    <option value="product" {{ $ogType === 'product' ? 'selected' : '' }}>product</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2 form-group">
                                                <label>Locale</label>
                                                <input type="text" name="og_locale" maxlength="20" class="form-control" value="{{ old('og_locale', $settings['og_locale'] ?? 'en_IN') }}" placeholder="en_IN">
                                            </div>
                                            <div class="col-12 form-group">
                                                <label>WhatsApp / Open Graph Description (<code>og:description</code>)</label>
                                                <textarea name="og_description" id="ogMetaDesc" rows="2" maxlength="500" class="form-control seo-live-input" placeholder="Defaults to Meta Description if left blank">{{ old('og_description', $settings['og_description'] ?? '') }}</textarea>
                                            </div>

                                            <div class="col-12">
                                                <label>Default Social Share Thumbnail (<code>og:image</code> — 1200×630 recommended)</label>
                                                <input type="hidden" id="settingsSelectedOgImage" name="selected_og_image" value="{{ $ogImgPath }}">
                                                <div class="row align-items-center">
                                                    <div class="col-sm-4 mb-2 mb-sm-0">
                                                        <div class="text-center p-2 rounded bg-light border">
                                                            <img id="settingsOgPreview" src="{{ $ogImgPath ? asset(ltrim($ogImgPath, '/')) : '' }}" alt="OG Image" class="{{ $ogImgPath ? '' : 'd-none' }}" style="max-height: 90px; max-width: 100%; object-fit: cover; border-radius: 6px;">
                                                            @if(!$ogImgPath)
                                                                <span class="text-muted small d-block py-3">Uses Brand Logo / Fallback</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-8">
                                                        <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                                                            <button type="button" class="btn btn-sm btn-shivam" data-media-picker="1" data-mode="single" data-folder="settings" data-target-input="#settingsSelectedOgImage" data-target-preview="#settingsOgPreview">
                                                                <i class="fas fa-images"></i> Choose Share Image
                                                            </button>
                                                            <input type="file" name="og_image" class="form-control-file w-auto" accept="image/*">
                                                        </div>
                                                        @if($ogImgPath)
                                                            <div class="custom-control custom-checkbox">
                                                                <input type="checkbox" class="custom-control-input" id="remove_og_image" name="remove_og_image" value="1">
                                                                <label class="custom-control-label small text-danger" for="remove_og_image">Remove custom OG image</label>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- X (Twitter) Card -->
                                    <div class="tab-pane fade" id="appMetaTwitter" role="tabpanel">
                                        <div class="alert alert-light border small py-2 mb-3">
                                            <i class="fab fa-twitter text-info mr-1"></i>
                                            <strong>X (Twitter) Card</strong> controls how links expand when shared on X. Leave fields blank to fall back cleanly to Open Graph / Default SEO tags.
                                        </div>
                                        <div class="row">
                                            <div class="col-md-4 form-group">
                                                <label>X Card Layout (<code>twitter:card</code>)</label>
                                                @php $twCard = old('twitter_card_type', $settings['twitter_card_type'] ?? 'summary_large_image'); @endphp
                                                <select name="twitter_card_type" class="form-control">
                                                    <option value="summary_large_image" {{ $twCard === 'summary_large_image' ? 'selected' : '' }}>Summary Large Image (Recommended)</option>
                                                    <option value="summary" {{ $twCard === 'summary' ? 'selected' : '' }}>Compact Summary Square</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4 form-group">
                                                <label>X Brand Handle (<code>twitter:site</code>)</label>
                                                <input type="text" name="twitter_site" maxlength="60" class="form-control" value="{{ old('twitter_site', $settings['twitter_site'] ?? '') }}" placeholder="@shivamsglobe">
                                            </div>
                                            <div class="col-md-4 form-group">
                                                <label>X Creator Handle (<code>twitter:creator</code>)</label>
                                                <input type="text" name="twitter_creator" maxlength="60" class="form-control" value="{{ old('twitter_creator', $settings['twitter_creator'] ?? '') }}" placeholder="@shivams">
                                            </div>
                                            <div class="col-12 form-group">
                                                <label>X Card Title (<code>twitter:title</code>)</label>
                                                <input type="text" name="twitter_title" id="twitterMetaTitle" maxlength="180" class="form-control seo-live-input" value="{{ old('twitter_title', $settings['twitter_title'] ?? '') }}" placeholder="Defaults to OG / Meta Title if left blank">
                                            </div>
                                            <div class="col-12 form-group">
                                                <label>X Card Description (<code>twitter:description</code>)</label>
                                                <textarea name="twitter_description" id="twitterMetaDesc" rows="2" maxlength="500" class="form-control seo-live-input" placeholder="Defaults to OG / Meta Description if left blank">{{ old('twitter_description', $settings['twitter_description'] ?? '') }}</textarea>
                                            </div>
                                            <div class="col-12">
                                                <label>X Card Custom Image (<code>twitter:image</code>)</label>
                                                <input type="hidden" id="settingsSelectedTwitterImage" name="selected_twitter_image" value="{{ $twitterImgPath }}">
                                                <div class="row align-items-center">
                                                    <div class="col-sm-4 mb-2 mb-sm-0">
                                                        <div class="text-center p-2 rounded bg-light border">
                                                            <img id="settingsTwitterPreview" src="{{ $twitterImgPath ? asset(ltrim($twitterImgPath, '/')) : '' }}" alt="X Card Image" class="{{ $twitterImgPath ? '' : 'd-none' }}" style="max-height: 90px; max-width: 100%; object-fit: cover; border-radius: 6px;">
                                                            @if(!$twitterImgPath)
                                                                <span class="text-muted small d-block py-3">Inherits OG Share Image</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-8">
                                                        <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
                                                            <button type="button" class="btn btn-sm btn-outline-dark" data-media-picker="1" data-mode="single" data-folder="settings" data-target-input="#settingsSelectedTwitterImage" data-target-preview="#settingsTwitterPreview">
                                                                <i class="fas fa-images"></i> Choose X Image
                                                            </button>
                                                            <input type="file" name="twitter_image" class="form-control-file w-auto" accept="image/*">
                                                        </div>
                                                        @if($twitterImgPath)
                                                            <div class="custom-control custom-checkbox">
                                                                <input type="checkbox" class="custom-control-input" id="remove_twitter_image" name="remove_twitter_image" value="1">
                                                                <label class="custom-control-label small text-danger" for="remove_twitter_image">Remove custom X image</label>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 3: Verification, Analytics & Robots.txt -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-shield-alt text-danger"></i> Webmaster Verification, Pixels &amp; Robots.txt</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Google Search Console Code</label>
                                        <input type="text" name="seo_google_verification" maxlength="180" class="form-control" value="{{ old('seo_google_verification', $settings['seo_google_verification'] ?? '') }}" placeholder="verification token string">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Bing Webmaster Code</label>
                                        <input type="text" name="seo_bing_verification" maxlength="180" class="form-control" value="{{ old('seo_bing_verification', $settings['seo_bing_verification'] ?? '') }}" placeholder="msvalidate token">
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Facebook Domain Verification</label>
                                        <input type="text" name="seo_facebook_verification" maxlength="180" class="form-control" value="{{ old('seo_facebook_verification', $settings['seo_facebook_verification'] ?? '') }}" placeholder="fb verification token">
                                    </div>

                                    <div class="col-md-6 form-group">
                                        <label>Google Analytics 4 (GA4) Measurement ID</label>
                                        <input type="text" name="seo_ga4_id" maxlength="60" class="form-control" value="{{ old('seo_ga4_id', $settings['seo_ga4_id'] ?? '') }}" placeholder="G-XXXXXXXXXX">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Meta (Facebook) Pixel ID</label>
                                        <input type="text" name="seo_meta_pixel_id" maxlength="60" class="form-control" value="{{ old('seo_meta_pixel_id', $settings['seo_meta_pixel_id'] ?? '') }}" placeholder="Numeric Pixel ID">
                                    </div>

                                    <div class="col-12 form-group mb-0">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="mb-0">Custom <code>robots.txt</code> Rules (Leave blank for recommended SEO defaults)</label>
                                            <button type="button" id="fillDefaultRobotsBtn" class="btn btn-xs btn-outline-secondary">Load Recommended Default</button>
                                        </div>
                                        <textarea name="seo_robots_txt" id="seoRobotsTxt" rows="5" maxlength="3000" class="form-control font-monospace small" placeholder="{{ $defaultRobotsTxt }}">{{ old('seo_robots_txt', $settings['seo_robots_txt'] ?? '') }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Sidebar Column (4 cols): Live Preview + Favicon Upload + Sitemap Copy -->
                    <div class="col-lg-4">
                        <!-- Live Google / WhatsApp / X Preview Card -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h3 class="card-title"><i class="fas fa-eye text-danger"></i> Live Share Preview</h3>
                                <div class="btn-group btn-group-xs" id="seoPreviewModeGroup">
                                    <button type="button" class="btn btn-danger active" data-preview-mode="google">Google</button>
                                    <button type="button" class="btn btn-light border" data-preview-mode="whatsapp">WhatsApp</button>
                                    <button type="button" class="btn btn-light border" data-preview-mode="twitter">X</button>
                                </div>
                            </div>
                            <div class="card-body">
                                <!-- Google Snippet Preview -->
                                <div id="previewBoxGoogle" class="p-3 rounded border bg-white">
                                    <div class="d-flex align-items-center mb-1" style="gap: 8px;">
                                        <span class="rounded-circle bg-light border d-inline-flex align-items-center justify-content-center" style="width: 22px; height: 22px; font-size: 11px;">
                                            @if($faviconPath)
                                                <img src="{{ asset(ltrim($faviconPath, '/')) }}" alt="" style="width: 14px; height: 14px; object-fit: contain;">
                                            @else
                                                <i class="fas fa-globe text-muted"></i>
                                            @endif
                                        </span>
                                        <div style="line-height: 1.1;">
                                            <div class="small font-weight-bold text-dark">{{ $siteNameVal }}</div>
                                            <div class="text-muted" style="font-size: 11px;">{{ url('/') }}</div>
                                        </div>
                                    </div>
                                    <div id="liveGoogleTitle" class="font-weight-bold mb-1" style="color: #1A0DAB; font-size: 15px; line-height: 1.3;">{{ $defaultSeoTitle }}</div>
                                    <div id="liveGoogleDesc" class="text-muted small" style="line-height: 1.4;">{{ \Illuminate\Support\Str::limit($defaultSeoDesc, 160) }}</div>
                                </div>

                                <!-- WhatsApp Preview -->
                                <div id="previewBoxWhatsapp" class="p-2 rounded d-none" style="background: #E7FFDB; border: 1px solid #C8E6C9;">
                                    <div class="rounded overflow-hidden bg-white border mb-1">
                                        @php $waPreviewImg = $ogImgPath ? asset(ltrim($ogImgPath, '/')) : (!empty($settings['site_logo']) ? asset(ltrim($settings['site_logo'], '/')) : ''); @endphp
                                        @if($waPreviewImg)
                                            <img id="liveWaImage" src="{{ $waPreviewImg }}" alt="" style="width: 100%; height: 120px; object-fit: cover; display: block;">
                                        @endif
                                        <div class="p-2">
                                            <div class="font-weight-bold text-dark small mb-1" id="liveWaTitle">{{ old('og_title', $settings['og_title'] ?? '') ?: $defaultSeoTitle }}</div>
                                            <div class="text-muted" id="liveWaDesc" style="font-size: 11.5px; line-height: 1.35;">{{ \Illuminate\Support\Str::limit(old('og_description', $settings['og_description'] ?? '') ?: $defaultSeoDesc, 120) }}</div>
                                            <div class="text-muted mt-1" style="font-size: 10.5px;">{{ parse_url(url('/'), PHP_URL_HOST) ?: 'shivamsglobe.com' }}</div>
                                        </div>
                                    </div>
                                    <div class="text-primary small px-1" style="text-decoration: underline;">{{ url('/') }}</div>
                                </div>

                                <!-- X (Twitter) Preview -->
                                <div id="previewBoxTwitter" class="rounded border overflow-hidden bg-white d-none">
                                    @php $twPreviewImg = ($twitterImgPath ?: $ogImgPath) ? asset(ltrim($twitterImgPath ?: $ogImgPath, '/')) : (!empty($settings['site_logo']) ? asset(ltrim($settings['site_logo'], '/')) : ''); @endphp
                                    @if($twPreviewImg)
                                        <img id="liveTwImage" src="{{ $twPreviewImg }}" alt="" style="width: 100%; height: 130px; object-fit: cover; display: block;">
                                    @endif
                                    <div class="p-2">
                                        <div class="text-muted" style="font-size: 11px;">{{ parse_url(url('/'), PHP_URL_HOST) ?: 'shivamsglobe.com' }}</div>
                                        <div class="font-weight-bold text-dark small" id="liveTwTitle">{{ old('twitter_title', $settings['twitter_title'] ?? '') ?: (old('og_title', $settings['og_title'] ?? '') ?: $defaultSeoTitle) }}</div>
                                        <div class="text-muted" id="liveTwDesc" style="font-size: 11.5px; line-height: 1.35;">{{ \Illuminate\Support\Str::limit(old('twitter_description', $settings['twitter_description'] ?? '') ?: (old('og_description', $settings['og_description'] ?? '') ?: $defaultSeoDesc), 120) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Favicon & App Icon Upload Card -->
                        <div class="card">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-icons text-danger"></i> Favicon &amp; App Icons</h3></div>
                            <div class="card-body">
                                <label class="small font-weight-bold d-block">Browser Tab Favicon (<code>.ico</code>, <code>.png</code>, <code>.svg</code>)</label>
                                <input type="hidden" id="settingsSelectedFavicon" name="selected_favicon" value="{{ $faviconPath }}">

                                <div class="d-flex align-items-center p-2 mb-2 rounded bg-light border" style="gap: 10px;">
                                    <div class="bg-white border rounded d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; flex-shrink: 0;">
                                        <img id="settingsFaviconPreview" src="{{ $faviconPath ? asset(ltrim($faviconPath, '/')) : '' }}" alt="Favicon" class="{{ $faviconPath ? '' : 'd-none' }}" style="width: 24px; height: 24px; object-fit: contain;">
                                        @if(!$faviconPath)
                                            <i class="fas fa-globe text-muted"></i>
                                        @endif
                                    </div>
                                    <div class="small text-muted">Shown in browser tabs &amp; Google Search snippet beside site name.</div>
                                </div>

                                <button type="button" class="btn btn-sm btn-shivam btn-block mb-2" data-media-picker="1" data-mode="single" data-folder="settings" data-target-input="#settingsSelectedFavicon" data-target-preview="#settingsFaviconPreview">
                                    <i class="fas fa-images"></i> Choose Favicon from Media
                                </button>
                                <div class="shv-upload-box mb-2">
                                    <label class="small font-weight-bold mb-1">Or upload Favicon directly (.ico / .png / .svg):</label>
                                    <input type="file" name="site_favicon" class="form-control-file" accept=".ico,.png,.svg,.webp,.gif,.jpg,.jpeg,image/*">
                                </div>
                                @if($faviconPath)
                                    <div class="custom-control custom-checkbox mb-3">
                                        <input type="checkbox" class="custom-control-input" id="remove_favicon" name="remove_favicon" value="1">
                                        <label class="custom-control-label small text-danger" for="remove_favicon">Remove custom favicon</label>
                                    </div>
                                @endif

                                <hr class="my-3">

                                <label class="small font-weight-bold d-block">Apple Touch Icon (180×180 PNG for iOS Home Screen)</label>
                                <input type="hidden" id="settingsSelectedAppleIcon" name="selected_apple_icon" value="{{ $appleIconPath }}">
                                <div class="d-flex align-items-center mb-2" style="gap: 10px;">
                                    <div class="bg-light border rounded d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; flex-shrink: 0;">
                                        <img id="settingsAppleIconPreview" src="{{ $appleIconPath ? asset(ltrim($appleIconPath, '/')) : '' }}" alt="Apple Icon" class="{{ $appleIconPath ? '' : 'd-none' }}" style="width: 34px; height: 34px; object-fit: contain; border-radius: 6px;">
                                        @if(!$appleIconPath)
                                            <i class="fab fa-apple text-muted"></i>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1">
                                        <input type="file" name="site_apple_icon" class="form-control-file" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                                    </div>
                                </div>
                                @if($appleIconPath)
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="remove_apple_icon" name="remove_apple_icon" value="1">
                                        <label class="custom-control-label small text-danger" for="remove_apple_icon">Remove Apple icon</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Sitemap Link Copy & Robots Card -->
                        <div class="card">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-sitemap text-danger"></i> XML Sitemap &amp; Crawlers</h3></div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small font-weight-bold">Auto-Generated Sitemap</span>
                                    <span class="badge badge-soft-info tabular-nums">{{ $sitemapStats['total_urls'] ?? 0 }} Live URLs</span>
                                </div>
                                <div class="small text-muted mb-2">
                                    Includes {{ $sitemapStats['categories'] ?? 0 }} active categories &amp; {{ $sitemapStats['products'] ?? 0 }} active products.
                                </div>
                                <div class="input-group input-group-sm mb-2">
                                    <input type="text" id="sitemapUrlInput" class="form-control bg-light font-weight-bold" value="{{ $sitemapUrl }}" readonly>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-dark copy-url-btn" data-copy-target="#sitemapUrlInput">
                                            <i class="fas fa-copy mr-1"></i> Copy
                                        </button>
                                        <a href="{{ $sitemapUrl }}" target="_blank" rel="noopener" class="btn btn-outline-secondary" title="Open Sitemap XML">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </div>
                                </div>

                                <label class="small font-weight-bold mt-2 mb-1 d-block">Robots.txt URL</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="robotsUrlInput" class="form-control bg-light" value="{{ $robotsUrl }}" readonly>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-dark copy-url-btn" data-copy-target="#robotsUrlInput">
                                            <i class="fas fa-copy mr-1"></i> Copy
                                        </button>
                                        <a href="{{ $robotsUrl }}" target="_blank" rel="noopener" class="btn btn-outline-secondary" title="Open robots.txt">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Save Button Card -->
                        <div class="card">
                            <div class="card-body">
                                <button type="submit" class="btn btn-shivam btn-block py-2 font-weight-bold" style="height: 42px;">
                                    <i class="fas fa-save mr-1"></i> Save All Settings
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const activeTabInput = document.getElementById('settingsActiveTab');
    document.querySelectorAll('#settingsNavTabs a[data-toggle="pill"]').forEach(link => {
        link.addEventListener('shown.bs.tab', function (e) {
            if (activeTabInput) {
                activeTabInput.value = e.target.id === 'tab-seo-link' ? 'seo' : 'general';
            }
        });
        link.addEventListener('click', function (e) {
            if (activeTabInput) {
                activeTabInput.value = e.currentTarget.id === 'tab-seo-link' ? 'seo' : 'general';
            }
        });
    });

    // Color picker sync
    const picker = document.getElementById('seoThemeColorPicker');
    const colorText = document.getElementById('seoThemeColorText');
    picker?.addEventListener('input', () => { if (colorText) colorText.value = picker.value.toUpperCase(); });
    colorText?.addEventListener('input', () => {
        if (/^#[0-9a-fA-F]{6}$/.test(colorText.value) && picker) {
            picker.value = colorText.value;
        }
    });

    // Counters + live Google / WhatsApp / X preview
    const titleIn = document.getElementById('seoMetaTitle');
    const descIn = document.getElementById('seoMetaDesc');
    const ogTitleIn = document.getElementById('ogMetaTitle');
    const ogDescIn = document.getElementById('ogMetaDesc');
    const twTitleIn = document.getElementById('twitterMetaTitle');
    const twDescIn = document.getElementById('twitterMetaDesc');

    function updateSeoLive() {
        const titleVal = (titleIn?.value || '').trim();
        const descVal = (descIn?.value || '').trim();

        const titleCounter = document.getElementById('seoTitleCounter');
        const descCounter = document.getElementById('seoDescCounter');
        if (titleCounter) {
            titleCounter.textContent = titleVal.length + ' / 60 recommended';
            titleCounter.className = 'small tabular-nums ' + (titleVal.length > 65 ? 'text-warning font-weight-bold' : 'text-muted');
        }
        if (descCounter) {
            descCounter.textContent = descVal.length + ' / 160 recommended';
            descCounter.className = 'small tabular-nums ' + (descVal.length > 165 ? 'text-warning font-weight-bold' : 'text-muted');
        }

        const gTitle = titleVal || (document.getElementById('inputSiteName')?.value || "Shivam's");
        const gDesc = descVal || 'No meta description configured yet.';
        const ogTitle = (ogTitleIn?.value || '').trim() || gTitle;
        const ogDesc = (ogDescIn?.value || '').trim() || gDesc;
        const twTitle = (twTitleIn?.value || '').trim() || ogTitle;
        const twDesc = (twDescIn?.value || '').trim() || ogDesc;

        const elGTitle = document.getElementById('liveGoogleTitle');
        const elGDesc = document.getElementById('liveGoogleDesc');
        const elWaTitle = document.getElementById('liveWaTitle');
        const elWaDesc = document.getElementById('liveWaDesc');
        const elTwTitle = document.getElementById('liveTwTitle');
        const elTwDesc = document.getElementById('liveTwDesc');

        if (elGTitle) elGTitle.textContent = gTitle;
        if (elGDesc) elGDesc.textContent = gDesc.slice(0, 160);
        if (elWaTitle) elWaTitle.textContent = ogTitle;
        if (elWaDesc) elWaDesc.textContent = ogDesc.slice(0, 120);
        if (elTwTitle) elTwTitle.textContent = twTitle;
        if (elTwDesc) elTwDesc.textContent = twDesc.slice(0, 120);
    }

    document.querySelectorAll('.seo-live-input, #inputSiteName').forEach(el => {
        el.addEventListener('input', updateSeoLive);
    });
    updateSeoLive();

    // Preview switcher
    document.querySelectorAll('#seoPreviewModeGroup button').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#seoPreviewModeGroup button').forEach(b => {
                b.className = 'btn btn-light border';
            });
            btn.className = 'btn btn-danger active';
            const mode = btn.getAttribute('data-preview-mode');
            document.getElementById('previewBoxGoogle')?.classList.toggle('d-none', mode !== 'google');
            document.getElementById('previewBoxWhatsapp')?.classList.toggle('d-none', mode !== 'whatsapp');
            document.getElementById('previewBoxTwitter')?.classList.toggle('d-none', mode !== 'twitter');
        });
    });

    // Copy Sitemap / Robots URL
    document.querySelectorAll('.copy-url-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const target = document.querySelector(btn.getAttribute('data-copy-target'));
            if (!target) return;
            const text = target.value;
            const done = () => {
                const orig = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check mr-1"></i> Copied!';
                btn.classList.remove('btn-dark');
                btn.classList.add('btn-success');
                setTimeout(() => {
                    btn.innerHTML = orig;
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-dark');
                }, 1800);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done).catch(() => {
                    target.select();
                    document.execCommand('copy');
                    done();
                });
            } else {
                target.select();
                document.execCommand('copy');
                done();
            }
        });
    });

    // Load default robots.txt
    document.getElementById('fillDefaultRobotsBtn')?.addEventListener('click', function () {
        const box = document.getElementById('seoRobotsTxt');
        if (box) {
            box.value = @json($defaultRobotsTxt);
        }
    });
})();
</script>
@endpush
