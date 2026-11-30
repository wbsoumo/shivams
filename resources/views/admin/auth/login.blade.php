<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Sign In — {{ $siteSettings['site_name'] ?? "Shivam's" }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-premium.css') }}">
</head>
<body class="hold-transition login-page" style="background: #F5F6FA;">
<div class="login-box" style="width: 400px; max-width: 92vw;">
    <div class="card border shadow-sm" style="border-radius: 16px; overflow: hidden;">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <a href="{{ route('home') }}" class="d-inline-block mb-2">
                    @if(!empty($siteSettings['site_logo']))
                        <img src="{{ asset(ltrim($siteSettings['site_logo'], '/')) }}" alt="Shivam's" style="max-height: 46px; width: auto;">
                    @else
                        <span class="h2 font-weight-bold" style="color: #D91E2A; font-style: italic;">
                            Shivam's
                        </span>
                    @endif
                </a>
                <h1 class="h5 font-weight-bold mb-1" style="color: #111827;">Admin Control Center</h1>
                <p class="small text-muted mb-0">Sign in to manage catalog, prices, orders &amp; content</p>
            </div>

            @if(session('error'))
                <div class="alert alert-danger small py-2">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert alert-success small py-2">{{ session('success') }}</div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="small font-weight-bold">Email or Mobile</label>
                    <input type="text" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="admin@shivams.in" required autofocus>
                    @error('email')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="small font-weight-bold">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="remember" name="remember" value="1">
                        <label class="custom-control-label small text-muted" for="remember">Keep me signed in</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-shivam btn-block py-2 font-weight-bold" style="height: 42px;">
                    Sign In to Admin Panel
                </button>
            </form>

            <div class="mt-4 pt-3 border-top text-center small">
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
