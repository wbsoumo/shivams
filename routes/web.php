<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PriceControlController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ReelController as AdminReelController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SeoController;
use App\Services\LiveVisitorService;
use App\Services\VisitorTrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// Storefront Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::post('/wholesale-inquiry', [HomeController::class, 'submitInquiry'])
    ->middleware('throttle:inquiry')
    ->name('wholesale.inquiry');

// Product Catalog & Search
Route::get('/order-now', [CatalogController::class, 'orderCategories'])->name('order.categories');
Route::get('/explore-products', [CatalogController::class, 'exploreCategories'])->name('explore.categories');
Route::get('/collection/{slug}', [CatalogController::class, 'collection'])->name('collections.show');
Route::get('/products', [CatalogController::class, 'index'])->name('products.index');
Route::get('/category/{slug}', [CatalogController::class, 'category'])->name('categories.show');
Route::get('/product/{slug}', [CatalogController::class, 'show'])->name('products.show');
Route::get('/api/search-suggestions', [CatalogController::class, 'searchSuggestions'])
    ->middleware('throttle:catalog-search')
    ->name('products.suggestions');
Route::post('/api/visitor-ping', function (Request $request, LiveVisitorService $liveVisitors, VisitorTrackingService $visitorTracking) {
    $cookieId = (string) $request->cookie('shv_vid', '');
    $visitorId = $cookieId !== ''
        ? mb_substr($cookieId, 0, 64)
        : ($visitorTracking->findRecentVisitorIdForFingerprint($request) ?: (string) Str::uuid());
    $count = $liveVisitors->recordHit($request, $visitorId);

    $viewId = $request->filled('view_id') ? $request->integer('view_id') : null;
    $deltaSeconds = max(0, min(120, $request->integer('delta_seconds', 0)));
    $categorySlug = $request->filled('category_slug') ? trim((string) $request->input('category_slug')) : null;

    try {
        $visitorTracking->recordPing($request, $visitorId, $viewId, $deltaSeconds, $categorySlug);
    } catch (Throwable) {
        // Keep ping resilient
    }

    $response = response()->json(['ok' => true, 'count' => $count]);

    if ($cookieId === '') {
        $response->withCookie(
            cookie('shv_vid', $visitorId, 60 * 24 * 90, '/', null, $request->isSecure(), true, false, 'Lax')
        );
    }

    return $response;
})->middleware('throttle:visitor-ping')->name('visitor.ping');

// Cart Routes
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/item/{cartItem}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/item/{cartItem}', [CartController::class, 'remove'])->name('cart.remove');

// Customer Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login')->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-register')->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Customer Account & Order Checkout (Authenticated)
Route::middleware(['auth'])->group(function (): void {
    Route::get('/account', [AccountController::class, 'dashboard'])->name('account.dashboard');
    Route::get('/account/{section}', [AccountController::class, 'dashboard'])
        ->whereIn('section', ['overview', 'orders', 'price-access', 'profile', 'security'])
        ->name('account.section');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::post('/account/request-price-access', [AccountController::class, 'requestPriceAccess'])->name('account.price-access.request');
    Route::get('/account/orders/{order}', [AccountController::class, 'showOrder'])->name('account.orders.show');
    Route::get('/account/orders/{order}/pdf', [AccountController::class, 'downloadOrderPdf'])->name('account.orders.pdf');

    Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout.index');
    Route::post('/checkout', [OrderController::class, 'store'])->name('checkout.store');
    Route::get('/orders/{orderNumber}/success', [OrderController::class, 'success'])->name('orders.success');
    Route::get('/orders/{orderNumber}/pdf', [OrderController::class, 'downloadPdf'])->name('orders.pdf');
});

// Admin Authentication
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:auth-login')->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    // Protected AdminLTE 3 Panel Routes
    Route::middleware(['admin'])->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
        Route::get('live-visitors', function (LiveVisitorService $liveVisitors) {
            return response()->json([
                'count' => $liveVisitors->activeCount(),
                'updated_at' => now()->format('h:i:s A'),
            ]);
        })->name('live-visitors');

        // Products CRUD, Export & Arrangement
        Route::get('products/export', [AdminProductController::class, 'export'])->name('products.export.index');
        Route::post('products/export/preview', [AdminProductController::class, 'exportPreview'])->name('products.export.preview');
        Route::post('products/export/download', [AdminProductController::class, 'exportDownload'])->name('products.export.download');
        Route::get('products/arrange', [AdminProductController::class, 'arrange'])->name('products.arrange');
        Route::post('products/arrange', [AdminProductController::class, 'saveArrangement'])->name('products.arrange.save');
        Route::resource('products', AdminProductController::class)->except(['show']);
        Route::patch('products/{product}/toggle-status', [AdminProductController::class, 'toggleStatus'])->name('products.toggle-status');

        // Categories CRUD
        Route::resource('categories', AdminCategoryController::class)->except(['show']);
        Route::patch('categories/{category}/toggle-status', [AdminCategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
        Route::post('categories/{category}/merge', [AdminCategoryController::class, 'merge'])->name('categories.merge');

        // Per-Category Price Visibility (ON/OFF), Order Page Visibility (ON/OFF) & Price Editor
        Route::get('price-control', [PriceControlController::class, 'index'])->name('price-control.index');
        Route::patch('price-control/{priceGroup}/toggle', [PriceControlController::class, 'toggleGroup'])->name('price-control.toggle');
        Route::patch('price-control/{priceGroup}/toggle-active', [PriceControlController::class, 'toggleActive'])->name('price-control.toggle-active');
        Route::put('price-control/{priceGroup}/prices', [PriceControlController::class, 'updatePrices'])->name('price-control.update-prices');

        // Bulk Excel/CSV Import, Pending Review, History & Rollback
        Route::prefix('imports')->name('imports.')->group(function (): void {
            Route::get('/', [ProductImportController::class, 'index'])->name('index');
            Route::post('/preview', [ProductImportController::class, 'preview'])->name('preview');
            Route::post('/confirm-stage', [ProductImportController::class, 'confirmStage'])->name('confirm-stage');
            Route::get('/sample/{format?}', [ProductImportController::class, 'downloadSample'])->name('sample');

            Route::get('/pending-reviews', [ProductImportController::class, 'pendingReviews'])->name('pending');
            Route::post('/approve', [ProductImportController::class, 'approve'])->name('approve');
            Route::post('/reject', [ProductImportController::class, 'reject'])->name('reject');
            Route::post('/batch/{batch}/approve', [ProductImportController::class, 'approveBatch'])->name('batch.approve');
            Route::post('/batch/{batch}/reject', [ProductImportController::class, 'rejectBatch'])->name('batch.reject');

            Route::get('/history', [ProductImportController::class, 'history'])->name('history');
            Route::get('/history/{batch}', [ProductImportController::class, 'showBatch'])->name('batch.show');
            Route::post('/history/{batch}/rollback', [ProductImportController::class, 'rollback'])->name('batch.rollback');
            Route::get('/logs', [ProductImportController::class, 'logs'])->name('logs');
        });

        // Orders & PDF
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::put('orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('orders/{order}/regenerate-pdf', [AdminOrderController::class, 'regeneratePdf'])->name('orders.regenerate-pdf');
        Route::get('orders/{order}/pdf', [AdminOrderController::class, 'downloadPdf'])->name('orders.pdf');

        // Customers & Price Access Management
        Route::get('customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [AdminCustomerController::class, 'show'])->name('customers.show');
        Route::get('customers/{customer}/edit', [AdminCustomerController::class, 'edit'])->name('customers.edit');
        Route::put('customers/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');
        Route::patch('customers/{customer}/toggle-active', [AdminCustomerController::class, 'toggleActive'])->name('customers.toggle-active');
        Route::patch('customers/{customer}/toggle-price-access', [AdminCustomerController::class, 'togglePriceAccess'])->name('customers.toggle-price-access');
        Route::patch('customers/{customer}/toggle-stock-access', [AdminCustomerController::class, 'toggleStockAccess'])->name('customers.toggle-stock-access');
        Route::patch('customers/{customer}/price-tier', [AdminCustomerController::class, 'updatePriceTier'])->name('customers.price-tier');
        Route::patch('customers/{customer}/restrictions', [AdminCustomerController::class, 'updateRestrictions'])->name('customers.restrictions');

        // Reels Section Management
        Route::resource('reels', AdminReelController::class)->except(['show']);

        // Media Gallery & Upload Manager
        Route::get('media', [AdminMediaController::class, 'index'])->name('media.index');
        Route::get('media/list-json', [AdminMediaController::class, 'listJson'])->name('media.list-json');
        Route::post('media/upload', [AdminMediaController::class, 'upload'])->name('media.upload');
        Route::delete('media/{medium}', [AdminMediaController::class, 'destroy'])->name('media.destroy');

        // CMS: Banners, Sections, Inquiries & Site Settings
        Route::prefix('cms')->name('cms.')->group(function (): void {
            Route::get('/banners', [CmsController::class, 'banners'])->name('banners');
            Route::post('/banners/sizes', [CmsController::class, 'updateBannerSizes'])->name('banners.sizes');
            Route::get('/banners/create', [CmsController::class, 'createBanner'])->name('banners.create');
            Route::post('/banners', [CmsController::class, 'storeBanner'])->name('banners.store');
            Route::get('/banners/{banner}/edit', [CmsController::class, 'editBanner'])->name('banners.edit');
            Route::put('/banners/{banner}', [CmsController::class, 'updateBanner'])->name('banners.update');
            Route::delete('/banners/{banner}', [CmsController::class, 'destroyBanner'])->name('banners.destroy');

            Route::get('/sections', [CmsController::class, 'sections'])->name('sections');
            Route::post('/sections/order', [CmsController::class, 'updateSectionsOrder'])->name('sections.order');
            Route::put('/sections/{section}', [CmsController::class, 'updateSectionContent'])->name('sections.update');

            Route::get('/settings', [CmsController::class, 'settings'])->name('settings');
            Route::post('/settings', [CmsController::class, 'updateSettings'])->name('settings.update');

            Route::get('/inquiries', [CmsController::class, 'inquiries'])->name('inquiries');
            Route::patch('/inquiries/{inquiry}/status', [CmsController::class, 'updateInquiryStatus'])->name('inquiries.status');
        });
    });
});
