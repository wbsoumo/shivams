@extends('layouts.admin')

@section('title', 'Website Settings & Social Links')
@section('page_title', 'Website Settings')
@section('page_subtitle', 'Manage brand logo, wholesale price visibility rules, WhatsApp & Instagram links, and footer contact info')

@section('content')
    <form action="{{ route('admin.cms.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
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
                                <input type="text" name="site_name" class="form-control" required value="{{ old('site_name', $settings['site_name'] ?? "Shivam's") }}">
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
    </form>
@endsection
