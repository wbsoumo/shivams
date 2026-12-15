<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\ImportBatch;
use App\Models\Order;
use App\Models\ProductImportItem;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\CartService;
use App\Services\LiveVisitorService;
use App\Services\PricingVisibilityService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();

        RateLimiter::for('auth-login', function (Request $request): Limit {
            $loginKey = strtolower(trim((string) ($request->input('login') ?: $request->input('email', ''))));

            return Limit::perMinute(10)->by($loginKey.'|'.$request->ip());
        });

        RateLimiter::for('auth-register', fn (Request $request): Limit => Limit::perMinutes(10, 10)->by($request->ip()));
        RateLimiter::for('inquiry', fn (Request $request): Limit => Limit::perMinutes(10, 10)->by($request->ip()));
        RateLimiter::for('visitor-ping', fn (Request $request): Limit => Limit::perMinute(90)->by($request->ip()));
        RateLimiter::for('catalog-search', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));

        View::composer(['layouts.storefront', 'storefront.*'], function ($view): void {
            if (! Schema::hasTable('site_settings')) {
                return;
            }

            $settings = SiteSetting::getAllCached();
            $pricingService = app(PricingVisibilityService::class);
            $cartService = app(CartService::class);

            $user = Auth::user();
            $canViewPrices = $pricingService->canViewPrices($user instanceof User ? $user : null);
            $canPlaceOrders = $pricingService->canPlaceOrders($user instanceof User ? $user : null);

            $view->with([
                'siteSettings' => $settings,
                'navCategories' => Category::query()->active()->get(),
                'cartItemCount' => $cartService->getItemCount(),
                'cartDistinctCount' => $cartService->getDistinctCount(),
                'cartProductMap' => $cartService->getProductQuantityMap(),
                'canViewPrices' => $canViewPrices,
                'canPlaceOrders' => $canPlaceOrders,
                'moqRequired' => ($settings['moq_required'] ?? '1') === '1',
                'pricingService' => $pricingService,
                'currencySymbol' => $settings['currency_symbol'] ?? '₹',
            ]);
        });

        View::composer(['layouts.admin', 'admin.*'], function ($view): void {
            if (! Schema::hasTable('site_settings')) {
                return;
            }

            $view->with([
                'siteSettings' => SiteSetting::getAllCached(),
                'liveVisitorsCount' => app(LiveVisitorService::class)->activeCount(),
                'pendingReviewsCount' => ProductImportItem::query()->where('status', 'pending')->count(),
                'pendingBatchesCount' => ImportBatch::query()->whereIn('status', ['pending_review', 'partially_approved'])->count(),
                'pendingOrdersCount' => Order::query()->where('status', 'Pending')->count(),
                'priceRequestsCount' => User::query()
                    ->where('role', 'customer')
                    ->where('price_access', false)
                    ->whereNotNull('price_access_requested_at')
                    ->count(),
            ]);
        });
    }
}
