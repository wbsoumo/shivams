@extends('layouts.storefront')

@section('title', 'Register — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-auth-shell">
    <div class="shv-container py-4 py-md-5 position-relative" style="z-index: 2;">
        <div class="row justify-content-center">
            <div class="col-md-9 col-lg-7">
                <div class="shv-auth-card">
                    <div class="shv-auth-corner-wave" aria-hidden="true"></div>

                    <div class="shv-auth-card-body">
                        <div class="text-center mb-4">
                            <span class="shv-auth-hero-icon mb-3">
                                <i class="fas fa-user-plus"></i>
                            </span>
                            <div class="mb-2">
                                <span class="shv-auth-eyebrow-pill">ACCOUNT REGISTRATION</span>
                            </div>
                            <h1 class="shv-auth-title mb-2">
                                <span>Create Your Shivam's</span>
                                <span class="shv-auth-title-red">
                                    <span class="shv-auth-line-left"></span>
                                    <span>Account</span>
                                    <span class="shv-auth-line-right"></span>
                                </span>
                            </h1>
                            <p class="shv-auth-sub mb-0">Register with your email address or mobile number to place orders and request price access.</p>
                        </div>

                        @if($errors->any())
                            <div class="alert alert-danger small rounded" style="border-radius: 12px;">
                                <ul class="mb-0 pl-3">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('register.submit') }}" method="POST" class="row">
                            @csrf
                            <div class="col-md-6 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegName">
                                    <i class="fas fa-user"></i>
                                    <span>Full Name <span class="text-danger">*</span></span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="text" id="shvRegName" name="name" value="{{ old('name') }}" class="shv-auth-input" required placeholder="Your full name">
                                </div>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegShop">
                                    <i class="fas fa-store"></i>
                                    <span>Shop / Business Name</span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="text" id="shvRegShop" name="shop_name" value="{{ old('shop_name') }}" class="shv-auth-input" placeholder="e.g. Shree Ganesh Mobiles">
                                </div>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegMobile">
                                    <i class="fas fa-phone-alt"></i>
                                    <span>Mobile Number</span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="text" id="shvRegMobile" name="mobile" value="{{ old('mobile') }}" class="shv-auth-input" placeholder="10-digit mobile number">
                                </div>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegEmail">
                                    <i class="fas fa-envelope"></i>
                                    <span>Email Address</span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="email" id="shvRegEmail" name="email" value="{{ old('email') }}" class="shv-auth-input" placeholder="you@example.com">
                                </div>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegGst">
                                    <i class="fas fa-file-invoice"></i>
                                    <span>GST Number (Optional)</span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="text" id="shvRegGst" name="gst_number" value="{{ old('gst_number') }}" class="shv-auth-input" placeholder="Optional GSTIN">
                                </div>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegAddress">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span>Shop / Delivery Address</span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="text" id="shvRegAddress" name="address" value="{{ old('address') }}" class="shv-auth-input" placeholder="Shop number, street, landmark">
                                </div>
                            </div>

                            <div class="col-md-4 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegCity">
                                    <i class="fas fa-city"></i>
                                    <span>City</span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="text" id="shvRegCity" name="city" value="{{ old('city') }}" class="shv-auth-input" placeholder="City">
                                </div>
                            </div>

                            <div class="col-md-4 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegState">
                                    <i class="fas fa-map"></i>
                                    <span>State</span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="text" id="shvRegState" name="state" value="{{ old('state') }}" class="shv-auth-input" placeholder="State">
                                </div>
                            </div>

                            <div class="col-md-4 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegPin">
                                    <i class="fas fa-hashtag"></i>
                                    <span>Pincode</span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="text" id="shvRegPin" name="pincode" value="{{ old('pincode') }}" class="shv-auth-input" placeholder="Pincode">
                                </div>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegPass">
                                    <i class="fas fa-lock"></i>
                                    <span>Password <span class="text-danger">*</span></span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="password" id="shvRegPass" name="password" class="shv-auth-input" required placeholder="Minimum 6 characters">
                                    <button type="button" class="shv-auth-eye-btn" data-toggle-pw="shvRegPass" aria-label="Show or hide password">
                                        <i class="far fa-eye-slash"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-md-6 form-group mb-3">
                                <label class="shv-auth-label" for="shvRegPassConf">
                                    <i class="fas fa-key"></i>
                                    <span>Confirm Password <span class="text-danger">*</span></span>
                                </label>
                                <div class="shv-auth-input-wrap">
                                    <input type="password" id="shvRegPassConf" name="password_confirmation" class="shv-auth-input" required placeholder="Repeat password">
                                    <button type="button" class="shv-auth-eye-btn" data-toggle-pw="shvRegPassConf" aria-label="Show or hide password confirmation">
                                        <i class="far fa-eye-slash"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-12 form-group mb-3">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="reqPrice" name="request_price_access" value="1" checked>
                                    <label class="form-check-label small text-dark font-weight-semibold" for="reqPrice">Request Admin approval to unlock product prices</label>
                                </div>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="shv-auth-submit-btn">
                                    <i class="fas fa-user-plus"></i>
                                    <span>Create Account</span>
                                </button>
                            </div>
                        </form>

                        <div class="text-center small border-top pt-3 mt-3 text-muted">
                            Already have an account?
                            <a href="{{ route('login') }}" class="text-danger font-weight-bold">Login Now</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <svg class="shv-auth-bottom-wave" viewBox="0 0 1440 70" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 44 C 460 -8, 980 86, 1440 24 L 1440 70 L 0 70 Z" fill="#D91E2A" fill-opacity="0.14"/>
        <path d="M0 54 C 440 16, 1020 80, 1440 38 L 1440 70 L 0 70 Z" fill="#D91E2A"/>
    </svg>
</div>
@endsection
