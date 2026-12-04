@extends('layouts.admin')

@section('title', 'Edit Customer')
@section('page_title', 'Edit Customer: '.$customer->name)
@section('page_subtitle', 'Update business details, account status & wholesale price access permissions')

@section('page_actions')
    <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-light border"><i class="fas fa-arrow-left"></i> Back to Profile</a>
@endsection

@section('content')
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3"><ul class="mb-0 pl-3 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form action="{{ route('admin.customers.update', $customer) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-user text-danger"></i> Customer &amp; Business Profile</h3></div>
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

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-shield-alt text-danger"></i> Permissions &amp; Notes</h3></div>
                    <div class="card-body">
                        <div class="custom-control custom-switch mb-3">
                            <input class="custom-control-input" type="checkbox" id="cust_active" name="is_active" value="1" {{ old('is_active', $customer->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" for="cust_active">Account Active</label>
                            <div class="small text-muted">Blocked users cannot sign in.</div>
                        </div>

                        <div class="custom-control custom-switch mb-3">
                            <input class="custom-control-input" type="checkbox" id="cust_price" name="price_access" value="1" {{ old('price_access', $customer->price_access) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold" style="color: #5B21B6;" for="cust_price">Enable Price Access</label>
                            <div class="small text-muted">Allows viewing live product prices &amp; totals when approval mode is active.</div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Allowed Price Tier (WP / RP / Both)</label>
                            @php $tierVal = old('price_tier', $customer->price_tier ?: 'default'); @endphp
                            <select name="price_tier" class="form-control">
                                <option value="default" {{ $tierVal === 'default' ? 'selected' : '' }}>Follow System Default (Settings)</option>
                                <option value="wp" {{ $tierVal === 'wp' ? 'selected' : '' }}>Wholesale Price (WP) Only</option>
                                <option value="rp" {{ $tierVal === 'rp' ? 'selected' : '' }}>Retail Price (RP) Only</option>
                                <option value="both" {{ $tierVal === 'both' ? 'selected' : '' }}>Both WP &amp; RP [WP (RP)]</option>
                            </select>
                            <div class="small text-muted mt-1">Controls whether this customer sees WP, RP, or both WP + (RP).</div>
                        </div>

                        <div class="form-group mb-3">
                            <label>Admin / Price Access Note</label>
                            <textarea name="price_access_note" rows="3" class="form-control">{{ old('price_access_note', $customer->price_access_note) }}</textarea>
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
