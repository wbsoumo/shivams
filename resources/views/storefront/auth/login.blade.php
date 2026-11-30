@extends('layouts.storefront')

@section('title', 'Login — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm" style="border-radius: 20px;">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <h1 class="h4 font-weight-bold mb-1">Retailer &amp; Customer Login</h1>
                        <p class="small text-muted mb-0">Sign in using your email address or mobile number</p>
                    </div>

                    <form action="{{ route('login.submit') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label class="small font-weight-bold">Email or Mobile Number *</label>
                            <input type="text" name="login" value="{{ old('login') }}" class="form-control @error('login') is-invalid @enderror" required autofocus placeholder="e.g. 9811111111 or shop@example.com">
                            @error('login')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="small font-weight-bold">Password *</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required placeholder="Enter your password">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                            <label class="form-check-label small" for="remember">Keep me signed in</label>
                        </div>

                        <button type="submit" class="shv-btn-red w-100 py-2 mb-3">
                            <i class="fas fa-sign-in-alt"></i> Login to Account
                        </button>
                    </form>

                    <div class="text-center small border-top pt-3">
                        New retailer or wholesaler?
                        <a href="{{ route('register') }}" class="text-danger font-weight-bold">Create an Account</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
