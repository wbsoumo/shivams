@extends('layouts.storefront')

@section('title', 'Register — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" style="border-radius: 20px;">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="badge px-3 py-2 mb-2" style="background: var(--shv-purple-soft); color: var(--shv-purple); font-weight: 700;">
                            RETAILER &amp; WHOLESALER REGISTRATION
                        </span>
                        <h1 class="h4 font-weight-bold mb-1">Create Your Shivam's Account</h1>
                        <p class="small text-muted mb-0">Register with your email address or mobile number to place orders and request wholesale price access.</p>
                    </div>

                    @if($errors->any())
                        <div class="alert alert-danger small">
                            <ul class="mb-0 pl-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('register.submit') }}" method="POST" class="row">
                        @csrf
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Full Name *</label>
                            <input type="text" name="name" value="{{ old('name') }}" class="form-control" required placeholder="Your full name">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Shop / Business Name</label>
                            <input type="text" name="shop_name" value="{{ old('shop_name') }}" class="form-control" placeholder="e.g. Shree Ganesh Mobiles">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Mobile Number (Email or Mobile required)</label>
                            <input type="text" name="mobile" value="{{ old('mobile') }}" class="form-control" placeholder="10-digit mobile number">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Email Address (Email or Mobile required)</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="you@example.com">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Business Type *</label>
                            <select name="business_type" class="form-control" required>
                                <option value="retailer" {{ old('business_type') === 'retailer' ? 'selected' : '' }}>Mobile Retailer</option>
                                <option value="wholesaler" {{ old('business_type') === 'wholesaler' ? 'selected' : '' }}>Wholesaler / Bulk Dealer</option>
                                <option value="individual" {{ old('business_type') === 'individual' ? 'selected' : '' }}>Individual Buyer</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">GST Number (Optional)</label>
                            <input type="text" name="gst_number" value="{{ old('gst_number') }}" class="form-control" placeholder="Optional GSTIN">
                        </div>
                        <div class="col-12 form-group">
                            <label class="small font-weight-bold">Shop / Delivery Address</label>
                            <input type="text" name="address" value="{{ old('address') }}" class="form-control" placeholder="Shop number, street, landmark">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">City</label>
                            <input type="text" name="city" value="{{ old('city') }}" class="form-control">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">State</label>
                            <input type="text" name="state" value="{{ old('state') }}" class="form-control">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Pincode</label>
                            <input type="text" name="pincode" value="{{ old('pincode') }}" class="form-control">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Password *</label>
                            <input type="password" name="password" class="form-control" required placeholder="Minimum 6 characters">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Confirm Password *</label>
                            <input type="password" name="password_confirmation" class="form-control" required placeholder="Repeat password">
                        </div>
                        <div class="col-12 form-group">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="reqPrice" name="request_price_access" value="1" checked>
                                <label class="form-check-label small" for="reqPrice">Request Admin approval to unlock wholesale product prices</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="shv-btn-red w-100 py-2">
                                <i class="fas fa-user-plus"></i> Register Account
                            </button>
                        </div>
                    </form>

                    <div class="text-center small border-top pt-3 mt-3">
                        Already registered?
                        <a href="{{ route('login') }}" class="text-danger font-weight-bold">Login here</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
