@extends('layouts.storefront')

@section('title', 'Login — '.($siteSettings['site_name'] ?? "Shivam's"))

@section('content')
<div class="shv-auth-shell">
    <div class="shv-container py-4 py-md-5 position-relative" style="z-index: 2;">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="shv-auth-card">
                    <div class="shv-auth-corner-wave" aria-hidden="true"></div>

                    <div class="shv-auth-card-body">
                        <div class="text-center mb-4">
                            <span class="shv-auth-hero-icon mb-3">
                                <i class="fas fa-users"></i>
                            </span>
                            <h1 class="shv-auth-title mb-2">
                                <span>Customer</span>
                                <span class="shv-auth-title-red">
                                    <span class="shv-auth-line-left"></span>
                                    <span>Login</span>
                                    <span class="shv-auth-line-right"></span>
                                </span>
                            </h1>
                            <p class="shv-auth-sub mb-0">Sign in using your email address or mobile number</p>
                        </div>

                        <form action="{{ route('login.submit') }}" method="POST">
                            @csrf
                            <div class="form-group mb-3">
                                <label class="shv-auth-label" for="shvLoginField">
                                    <i class="fas fa-envelope"></i>
                                    <span>Email or Mobile Number <span class="text-danger">*</span></span>
                                </label>
                                <div class="shv-auth-input-wrap @error('login') is-invalid @enderror">
                                    <span class="shv-auth-input-icon"><i class="far fa-envelope"></i></span>
                                    <input
                                        type="text"
                                        id="shvLoginField"
                                        name="login"
                                        value="{{ old('login') }}"
                                        class="shv-auth-input"
                                        required
                                        autofocus
                                        placeholder="e.g. 9811111111 or shop@example.com"
                                    >
                                </div>
                                @error('login')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group mb-3">
                                <label class="shv-auth-label" for="shvLoginPassword">
                                    <i class="fas fa-lock"></i>
                                    <span>Password <span class="text-danger">*</span></span>
                                </label>
                                <div class="shv-auth-input-wrap @error('password') is-invalid @enderror">
                                    <span class="shv-auth-input-icon"><i class="fas fa-lock"></i></span>
                                    <input
                                        type="password"
                                        id="shvLoginPassword"
                                        name="password"
                                        class="shv-auth-input"
                                        required
                                        placeholder="Enter your password"
                                    >
                                    <button type="button" class="shv-auth-eye-btn" data-toggle-pw="shvLoginPassword" aria-label="Show or hide password">
                                        <i class="far fa-eye-slash"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group form-check mb-3">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                                <label class="form-check-label small text-dark font-weight-semibold" for="remember">Keep me signed in</label>
                            </div>

                            <button type="submit" class="shv-auth-submit-btn">
                                <i class="fas fa-sign-in-alt"></i>
                                <span>Login to Account</span>
                            </button>
                        </form>

                        <div class="shv-auth-or">
                            <span>OR</span>
                        </div>

                        <a href="{{ route('register') }}" class="shv-auth-alt-card">
                            <span class="shv-auth-alt-icon">
                                <i class="fas fa-user-plus"></i>
                            </span>
                            <span class="shv-auth-alt-text">
                                <span class="shv-auth-alt-title">New to Shivam's?</span>
                                <span class="shv-auth-alt-cta">Create an Account</span>
                            </span>
                            <span class="shv-auth-alt-arrow">
                                <i class="fas fa-chevron-right"></i>
                            </span>
                        </a>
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
