@extends('layouts.admin')

@section('title', 'Edit Customer')
@section('page_title', 'Edit Customer: '.$customer->name)
@section('page_subtitle', 'Update business details, WP/RP price access tier & granular task restrictions')

@section('page_actions')
    <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-light border"><i class="fas fa-arrow-left"></i> Back to Control Center</a>
@endsection

@section('content')
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3"><ul class="mb-0 pl-3 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form action="{{ route('admin.customers.update', $customer) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-header bg-white"><h3 class="card-title font-weight-bold"><i class="fas fa-user text-danger mr-1"></i> Customer &amp; Business Profile</h3></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Full Name *</label>
                                <input type="text" name="name" class="form-control" required value="{{ old('name', $customer->name) }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Shop / Firm Name</label>
                                <input type="text" name="shop_name" class="form-control" value="{{ old('shop_name', $customer->shop_name) }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Business Type *</label>
                                <select name="business_type" class="form-control" required>
                                    <option value="retailer" {{ old('business_type', $customer->business_type) === 'retailer' ? 'selected' : '' }}>Retailer</option>
                                    <option value="wholesaler" {{ old('business_type', $customer->business_type) === 'wholesaler' ? 'selected' : '' }}>Wholesaler</option>
                                    <option value="individual" {{ old('business_type', $customer->business_type) === 'individual' ? 'selected' : '' }}>Individual</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Mobile Number</label>
                                <input type="text" name="mobile" class="form-control tabular-nums" value="{{ old('mobile', $customer->mobile) }}">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', $customer->email) }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>GST Number</label>
                                <input type="text" name="gst_number" class="form-control" value="{{ old('gst_number', $customer->gst_number) }}">
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Reset Password (Optional)</label>
                                <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep existing">
                            </div>
                            <div class="col-12 form-group">
                                <label>Delivery / Shop Address</label>
                                <input type="text" name="address" class="form-control" value="{{ old('address', $customer->address) }}">
                            </div>
                            <div class="col-md-4 form-group mb-md-0">
                                <label>City</label>
                                <input type="text" name="city" class="form-control" value="{{ old('city', $customer->city) }}">
                            </div>
                            <div class="col-md-4 form-group mb-md-0">
                                <label>State</label>
                                <input type="text" name="state" class="form-control" value="{{ old('state', $customer->state) }}">
                            </div>
                            <div class="col-md-4 form-group mb-0">
                                <label>Pincode</label>
                                <input type="text" name="pincode" class="form-control tabular-nums" value="{{ old('pincode', $customer->pincode) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card shadow-sm mb-3">
                    <div class="card-header bg-white"><h3 class="card-title font-weight-bold"><i class="fas fa-tags mr-1" style="color: #5B21B6;"></i> Price Access &amp; Tier</h3></div>
                    <div class="card-body">
                        <div class="custom-control custom-switch mb-3">
                            <input class="custom-control-input" type="checkbox" id="cust_price" name="price_access" value="1" {{ old('price_access', $customer->price_access) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" style="color: #5B21B6;" for="cust_price">Enable Price Access</label>
                            <div class="small text-muted">Allows viewing live product prices &amp; totals when approval mode is active.</div>
                        </div>

                        <div class="custom-control custom-switch mb-3">
                            <input class="custom-control-input" type="checkbox" id="cust_stock" name="stock_access" value="1" {{ old('stock_access', $customer->stock_access) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold text-success" for="cust_stock">Enable Stock Quantity Access</label>
                            <div class="small text-muted">Shows live available stock quantity next to <code>In Stock (Qty)</code> on product cards and product pages.</div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold small">Allowed Price Tier (WP / RP / Both)</label>
                            @php $tierVal = old('price_tier', $customer->price_tier ?: 'default'); @endphp
                            <select name="price_tier" class="form-control">
                                <option value="default" {{ $tierVal === 'default' ? 'selected' : '' }}>Follow System Default (Settings)</option>
                                <option value="wp" {{ $tierVal === 'wp' ? 'selected' : '' }}>Wholesale Price (WP) Only</option>
                                <option value="rp" {{ $tierVal === 'rp' ? 'selected' : '' }}>Retail Price (RP) Only</option>
                                <option value="both" {{ $tierVal === 'both' ? 'selected' : '' }}>Both WP &amp; RP [WP (RP)]</option>
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <label class="small font-weight-bold">Admin / Price Request Note</label>
                            <textarea name="price_access_note" rows="2" class="form-control">{{ old('price_access_note', $customer->price_access_note) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-white"><h3 class="card-title font-weight-bold"><i class="fas fa-shield-alt text-danger mr-1"></i> Account Status &amp; Task Restrictions</h3></div>
                    <div class="card-body small">
                        <div class="custom-control custom-switch mb-2">
                            <input class="custom-control-input" type="checkbox" id="cust_active" name="is_active" value="1" {{ old('is_active', $customer->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold text-success" for="cust_active">Account Active (Turn OFF for Full Block)</label>
                        </div>
                        <div class="custom-control custom-switch mb-2">
                            <input class="custom-control-input" type="checkbox" id="edit_blk_login" name="block_login" value="1" {{ old('block_login', $customer->block_login) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="edit_blk_login">Block Login Only</label>
                        </div>
                        <div class="custom-control custom-switch mb-2">
                            <input class="custom-control-input" type="checkbox" id="edit_blk_orders" name="block_orders" value="1" {{ old('block_orders', $customer->block_orders) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="edit_blk_orders">Block Placing New Orders</label>
                        </div>
                        <div class="custom-control custom-switch mb-2">
                            <input class="custom-control-input" type="checkbox" id="edit_blk_price" name="block_price_access" value="1" {{ old('block_price_access', $customer->block_price_access) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="edit_blk_price">Block Viewing Prices</label>
                        </div>
                        <div class="custom-control custom-switch mb-2">
                            <input class="custom-control-input" type="checkbox" id="edit_blk_profile" name="block_profile_edit" value="1" {{ old('block_profile_edit', $customer->block_profile_edit) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="edit_blk_profile">Block Profile &amp; Password Edit</label>
                        </div>
                        <div class="custom-control custom-switch mb-3">
                            <input class="custom-control-input" type="checkbox" id="edit_blk_inquiry" name="block_inquiry" value="1" {{ old('block_inquiry', $customer->block_inquiry) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="edit_blk_inquiry">Block Wholesale Inquiries</label>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Block Reason (Visible to Customer)</label>
                            <textarea name="block_reason" rows="2" class="form-control" placeholder="Optional explanation shown if blocked...">{{ old('block_reason', $customer->block_reason) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-shivam btn-block py-2 font-weight-bold" style="height: 42px;">
                            <i class="fas fa-save mr-1"></i> Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
