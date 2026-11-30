@extends('layouts.admin')

@section('title', 'Website Settings & Social Links')
@section('page_title', 'Website Settings, Price Access & Social Links')

@section('content')
    <div class="card card-shivam shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.cms.settings.update') }}" method="POST" enctype="multipart/form-data" class="row">
                @csrf

                <div class="col-12 mb-2"><h5 class="font-weight-bold text-danger border-bottom pb-2">Branding &amp; Header</h5></div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Website Name *</label>
                    <input type="text" name="site_name" class="form-control" required value="{{ old('site_name', $settings['site_name'] ?? "Shivam's") }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Tagline</label>
                    <input type="text" name="site_tagline" class="form-control" value="{{ old('site_tagline', $settings['site_tagline'] ?? '') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Website Logo</label>
                    <input type="hidden" id="settingsSelectedLogo" name="selected_logo" value="{{ old('selected_logo', $settings['site_logo'] ?? '') }}">
                    <div class="mb-2">
                        <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" data-media-picker="1" data-mode="single" data-folder="settings" data-target-input="#settingsSelectedLogo" data-target-preview="#settingsLogoPreview">
                            <i class="fas fa-images mr-1"></i> Choose or Upload Logo
                        </button>
                    </div>
                    <input type="file" name="site_logo" class="form-control-file" accept="image/*">
                    <div class="mt-2 d-flex align-items-center" style="gap: 10px;">
                        <img id="settingsLogoPreview" src="{{ !empty($settings['site_logo']) ? asset(ltrim($settings['site_logo'], '/')) : '' }}" alt="Logo" class="{{ !empty($settings['site_logo']) ? '' : 'd-none' }}" style="height: 38px; border: 1px solid #E5E7EB; border-radius: 6px; padding: 2px; background: #fff;">
                        @if(!empty($settings['site_logo']))
                            <label class="small mb-0 text-danger"><input type="checkbox" name="remove_logo" value="1"> Reset to wordmark</label>
                        @endif
                    </div>
                </div>

                <div class="col-12 mt-3 mb-2"><h5 class="font-weight-bold text-danger border-bottom pb-2">Price Visibility &amp; Ordering Rules</h5></div>
                <div class="col-md-5 form-group">
                    <label class="small font-weight-bold">Global Price Visibility Mode *</label>
                    <select name="price_visibility_mode" class="form-control">
                        @php $mode = old('price_visibility_mode', $settings['price_visibility_mode'] ?? 'approved_only'); @endphp
                        <option value="approved_only" {{ $mode === 'approved_only' ? 'selected' : '' }}>Only Approved Customers (Default — Hidden from guests &amp; unapproved users)</option>
                        <option value="logged_in_only" {{ $mode === 'logged_in_only' ? 'selected' : '' }}>Any Logged-In Customer</option>
                        <option value="hidden_all" {{ $mode === 'hidden_all' ? 'selected' : '' }}>Hide Prices From All Customers (Allow Orders Without Prices)</option>
                        <option value="public" {{ $mode === 'public' ? 'selected' : '' }}>Publicly Visible to All Visitors</option>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label class="small font-weight-bold">Currency Symbol</label>
                    <input type="text" name="currency_symbol" class="form-control" required value="{{ old('currency_symbol', $settings['currency_symbol'] ?? '₹') }}">
                </div>
                <div class="col-md-5 form-group d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="allow_orders" name="allow_orders_without_price_access" value="1" {{ ($settings['allow_orders_without_price_access'] ?? '1') === '1' ? 'checked' : '' }}>
                        <label class="form-check-label font-weight-bold small" for="allow_orders">
                            Allow registered customers to place orders even when prices are hidden
                        </label>
                    </div>
                </div>

                <div class="col-12 mt-3 mb-2"><h5 class="font-weight-bold text-danger border-bottom pb-2">WhatsApp &amp; Instagram Links</h5></div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Official WhatsApp Number (with country code)</label>
                    <input type="text" name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number', $settings['whatsapp_number'] ?? '') }}" placeholder="919876543210">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Instagram Profile URL</label>
                    <input type="url" name="instagram_url" class="form-control" value="{{ old('instagram_url', $settings['instagram_url'] ?? '') }}">
                </div>
                <div class="col-md-4 form-group d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="float_social" name="show_floating_social" value="1" {{ ($settings['show_floating_social'] ?? '1') === '1' ? 'checked' : '' }}>
                        <label class="form-check-label font-weight-bold small" for="float_social">Show Floating WhatsApp &amp; Instagram Icons</label>
                    </div>
                </div>
                <div class="col-12 form-group">
                    <label class="small font-weight-bold">Default WhatsApp Message Text</label>
                    <input type="text" name="whatsapp_prefill" class="form-control" value="{{ old('whatsapp_prefill', $settings['whatsapp_prefill'] ?? '') }}">
                </div>

                <div class="col-12 mt-3 mb-2"><h5 class="font-weight-bold text-danger border-bottom pb-2">Contact &amp; Footer Information</h5></div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Contact Phone</label>
                    <input type="text" name="contact_phone" class="form-control" value="{{ old('contact_phone', $settings['contact_phone'] ?? '') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Contact Email</label>
                    <input type="email" name="contact_email" class="form-control" value="{{ old('contact_email', $settings['contact_email'] ?? '') }}">
                </div>
                <div class="col-md-4 form-group">
                    <label class="small font-weight-bold">Business Hours</label>
                    <input type="text" name="business_hours" class="form-control" value="{{ old('business_hours', $settings['business_hours'] ?? '') }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">Shop / Warehouse Address</label>
                    <input type="text" name="contact_address" class="form-control" value="{{ old('contact_address', $settings['contact_address'] ?? '') }}">
                </div>
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold">GST / Business Info Line</label>
                    <input type="text" name="gst_info" class="form-control" value="{{ old('gst_info', $settings['gst_info'] ?? '') }}">
                </div>
                <div class="col-12 form-group">
                    <label class="small font-weight-bold">Footer About Text</label>
                    <textarea name="footer_about" rows="2" class="form-control">{{ old('footer_about', $settings['footer_about'] ?? '') }}</textarea>
                </div>

                <div class="col-12 border-top pt-3">
                    <button type="submit" class="btn btn-shivam px-4"><i class="fas fa-save mr-1"></i> Save All Settings</button>
                </div>
            </form>
        </div>
    </div>
@endsection
