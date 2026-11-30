<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — Shivam's</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/adminlte.min.css') }}">
</head>
<body class="hold-transition login-page" style="background: #FDF1F2;">
<div class="login-box">
    <div class="card card-outline" style="border-top: 4px solid #D91E2A; border-radius: 14px; overflow: hidden;">
        <div class="card-header text-center bg-white py-3">
            <a href="{{ route('home') }}">
                @if(!empty($siteSettings['site_logo']))
                    <img src="{{ asset(ltrim($siteSettings['site_logo'], '/')) }}" alt="Shivam's" style="max-height: 44px; width: auto;">
                @else
                    <span class="h2 font-weight-bold" style="color: #D91E2A; font-style: italic;">
                        Shivam's <small class="text-muted" style="font-size: 13px; font-style: normal;">Admin</small>
                    </span>
                @endif
            </a>
        </div>
        <div class="card-body">
            <p class="login-box-msg">Sign in to manage products, prices, orders &amp; content</p>

            @if(session('error'))
                <div class="alert alert-danger small">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert alert-success small">{{ session('success') }}</div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST">
                @csrf
                <div class="input-group mb-3">
                    <input type="text" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="Admin Email or Mobile" required autofocus>
                    <div class="input-group-append">
                        <div class="input-group-text"><span class="fas fa-envelope"></span></div>
                    </div>
                    @error('email')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="input-group mb-3">
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                    <div class="input-group-append">
                        <div class="input-group-text"><span class="fas fa-lock"></span></div>
                    </div>
                </div>
                <div class="row align-items-center">
                    <div class="col-7">
                        <div class="icheck-primary">
                            <input type="checkbox" id="remember" name="remember" value="1">
                            <label for="remember" class="small mb-0">Remember Me</label>
                        </div>
                    </div>
                    <div class="col-5">
                        <button type="submit" class="btn btn-danger btn-block font-weight-bold" style="background: #D91E2A;">Sign In</button>
                    </div>
                </div>
            </form>

            <div class="mt-3 text-center small">
                <a href="{{ route('home') }}" class="text-muted"><i class="fas fa-arrow-left mr-1"></i> Back to Storefront</a>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/adminlte/js/adminlte.min.js') }}"></script>
</body>
</html>
