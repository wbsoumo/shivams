<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\VisitorActivity;
use App\Models\VisitorPageView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class VisitorTrackingService
{
    /**
     * Canonical Indian state/UT coordinates for fallback map plotting when city lat/lng is unavailable.
     *
     * @var array<string, array{lat: float, lon: float}>
     */
    public const INDIA_STATE_COORDS = [
        'Andaman and Nicobar' => ['lat' => 11.6234, 'lon' => 92.7265],
        'Andhra Pradesh' => ['lat' => 15.9129, 'lon' => 79.7400],
        'Arunachal Pradesh' => ['lat' => 28.2180, 'lon' => 94.7278],
        'Assam' => ['lat' => 26.2006, 'lon' => 92.9376],
        'Bihar' => ['lat' => 25.5941, 'lon' => 85.1376],
        'Chandigarh' => ['lat' => 30.7333, 'lon' => 76.7794],
        'Chhattisgarh' => ['lat' => 21.2787, 'lon' => 81.8661],
        'Dadra and Nagar Haveli' => ['lat' => 20.1809, 'lon' => 73.0169],
        'Daman and Diu' => ['lat' => 20.3974, 'lon' => 72.8328],
        'Delhi' => ['lat' => 28.6139, 'lon' => 77.2090],
        'Goa' => ['lat' => 15.2993, 'lon' => 74.1240],
        'Gujarat' => ['lat' => 23.0225, 'lon' => 72.5714],
        'Haryana' => ['lat' => 29.0588, 'lon' => 76.0856],
        'Himachal Pradesh' => ['lat' => 31.1048, 'lon' => 77.1734],
        'Jammu and Kashmir' => ['lat' => 34.0837, 'lon' => 74.7973],
        'Jharkhand' => ['lat' => 23.3441, 'lon' => 85.3096],
        'Karnataka' => ['lat' => 12.9716, 'lon' => 77.5946],
        'Kerala' => ['lat' => 9.9312, 'lon' => 76.2673],
        'Lakshadweep' => ['lat' => 10.5667, 'lon' => 72.6417],
        'Madhya Pradesh' => ['lat' => 23.2599, 'lon' => 77.4126],
        'Maharashtra' => ['lat' => 19.0760, 'lon' => 72.8777],
        'Manipur' => ['lat' => 24.8170, 'lon' => 93.9368],
        'Meghalaya' => ['lat' => 25.5788, 'lon' => 91.8933],
        'Mizoram' => ['lat' => 23.7271, 'lon' => 92.7176],
        'Nagaland' => ['lat' => 25.6751, 'lon' => 94.1086],
        'Odisha' => ['lat' => 20.2961, 'lon' => 85.8245],
        'Puducherry' => ['lat' => 11.9416, 'lon' => 79.8083],
        'Punjab' => ['lat' => 30.9010, 'lon' => 75.8573],
        'Rajasthan' => ['lat' => 26.9124, 'lon' => 75.7873],
        'Sikkim' => ['lat' => 27.3389, 'lon' => 88.6065],
        'Tamil Nadu' => ['lat' => 13.0827, 'lon' => 80.2707],
        'Telangana' => ['lat' => 17.3850, 'lon' => 78.4867],
        'Tripura' => ['lat' => 23.8315, 'lon' => 91.2868],
        'Uttar Pradesh' => ['lat' => 26.8467, 'lon' => 80.9462],
        'Uttarakhand' => ['lat' => 30.3165, 'lon' => 78.0322],
        'West Bengal' => ['lat' => 22.5726, 'lon' => 88.3639],
    ];

    /**
     * Reuse a recent visitor_id when a client omits cookies from the exact same IP + device/browser/OS.
     */
    public function findRecentVisitorIdForFingerprint(Request $request): ?string
    {
        $ua = (string) $request->userAgent();
        if ($this->isAutomatedBot($ua)) {
            return null;
        }

        $ip = $this->resolveClientIp($request);
        if ($ip === null || $ip === '') {
            return null;
        }

        return VisitorPageView::query()
            ->where('ip_address', $ip)
            ->where('device_type', $this->detectDevice($ua))
            ->where('browser', $this->detectBrowser($ua))
            ->where('os', $this->detectOs($ua))
            ->where('viewed_at', '>=', now()->subMinutes(15))
            ->orderByDesc('id')
            ->value('visitor_id');
    }

    /**
     * Record a storefront GET page view without delaying the HTTP response.
     */
    public function recordPageView(Request $request, string $visitorId): ?VisitorPageView
    {
        $ua = (string) $request->userAgent();
        if ($this->isAutomatedBot($ua)) {
            return null;
        }

        $route = $request->route();
        $routeName = $route?->getName();
        $path = '/'.ltrim($request->path(), '/');
        if ($path === '//') {
            $path = '/';
        }

        $productId = null;
        $categoryId = null;
        $pageTitle = null;
        $pageType = 'other';

        if ($routeName === 'home') {
            $pageType = 'home';
            $pageTitle = 'Homepage';
            $catSlug = trim((string) $request->query('category', ''));
            if ($catSlug !== '' && $catSlug !== 'all') {
                $cat = Category::query()->where('slug', $catSlug)->first(['id', 'name']);
                if ($cat) {
                    $categoryId = $cat->id;
                    $pageTitle = 'Home — '.$cat->name;
                }
            }
        } elseif ($routeName === 'products.show') {
            $pageType = 'product';
            $slug = (string) ($route?->parameter('slug') ?? '');
            if ($slug !== '') {
                $prod = Product::query()->where('slug', $slug)->first(['id', 'category_id', 'name']);
                if ($prod) {
                    $productId = $prod->id;
                    $categoryId = $prod->category_id;
                    $pageTitle = $prod->name;
                }
            }
        } elseif ($routeName === 'categories.show') {
            $pageType = 'category';
            $slug = (string) ($route?->parameter('slug') ?? '');
            if ($slug !== '') {
                $cat = Category::query()->where('slug', $slug)->first(['id', 'name']);
                if ($cat) {
                    $categoryId = $cat->id;
                    $pageTitle = $cat->name;
                }
            }
        } elseif (in_array($routeName, ['products.index', 'collections.show', 'explore.categories', 'order.categories'], true)) {
            $pageType = 'catalog';
            $pageTitle = match ($routeName) {
                'explore.categories' => 'Explore Products',
                'order.categories' => 'Order Now Collections',
                'collections.show' => 'Collection: '.(string) ($route?->parameter('slug') ?? ''),
                default => 'All Products Catalog',
            };
        } elseif ($routeName === 'cart.index') {
            $pageType = 'cart';
            $pageTitle = 'Shopping Cart';
        } elseif (in_array($routeName, ['checkout.index', 'orders.success'], true)) {
            $pageType = 'checkout';
            $pageTitle = $routeName === 'checkout.index' ? 'Checkout' : 'Order Success';
        } elseif (is_string($routeName) && str_starts_with($routeName, 'account.')) {
            $pageType = 'account';
            $pageTitle = 'Customer Account';
        } elseif ($routeName === 'about') {
            $pageType = 'info';
            $pageTitle = 'About Us';
        }

        $ip = $this->resolveClientIp($request);
        $geo = $this->resolveGeoFromHeadersOrCache($request, $ip, false);
        $referrer = (string) $request->headers->get('referer', '');
        $deviceType = $this->detectDevice($ua);
        $userId = $request->user()?->id;
        $hasVerifiedHistory = $visitorId !== '' && VisitorPageView::query()
            ->where('visitor_id', $visitorId)
            ->where('is_verified', true)
            ->exists();

        $now = now();
        $view = VisitorPageView::query()->create([
            'visitor_id' => $visitorId,
            'session_id' => $request->hasSession() ? $request->session()->getId() : null,
            'user_id' => $userId,
            'product_id' => $productId,
            'category_id' => $categoryId,
            'path' => mb_substr($path, 0, 255),
            'page_title' => $pageTitle ? mb_substr($pageTitle, 0, 180) : null,
            'route_name' => $routeName ? mb_substr($routeName, 0, 100) : null,
            'page_type' => $pageType,
            'referrer' => $referrer !== '' ? mb_substr($referrer, 0, 255) : null,
            'referrer_source' => $this->classifyReferrer($referrer, $request->getHost()),
            'device_type' => $deviceType,
            'browser' => $this->detectBrowser($ua),
            'os' => $this->detectOs($ua),
            'ip_address' => $ip,
            'country_code' => $geo['country_code'],
            'state_name' => $geo['state_name'],
            'city_name' => $geo['city_name'],
            'latitude' => $geo['latitude'],
            'longitude' => $geo['longitude'],
            'duration_seconds' => 0,
            'is_verified' => ($userId !== null) || $hasVerifiedHistory,
            'viewed_at' => $now,
            'last_active_at' => $now,
        ]);

        VisitorActivity::query()->create([
            'visitor_id' => $visitorId,
            'user_id' => $userId,
            'product_id' => $productId,
            'category_id' => $categoryId,
            'event_type' => 'page_view',
            'event_label' => $pageTitle ?: $path,
            'path' => mb_substr($path, 0, 255),
            'device_type' => $deviceType,
            'state_name' => $geo['state_name'],
            'occurred_at' => $now,
        ]);

        return $view;
    }

    /**
     * Update active duration on an existing page view and enrich geo/user data in the background heartbeat.
     */
    public function recordPing(
        Request $request,
        string $visitorId,
        ?int $viewId = null,
        int $deltaSeconds = 0,
        ?string $categorySlug = null
    ): void {
        $ua = (string) $request->userAgent();
        if ($this->isAutomatedBot($ua)) {
            return;
        }

        $ip = $this->resolveClientIp($request);
        $geo = $this->resolveGeoFromHeadersOrCache($request, $ip, true);
        $userId = $request->user()?->id;
        $safeDelta = max(0, min(120, $deltaSeconds));

        if ($viewId !== null && $viewId > 0) {
            $view = VisitorPageView::query()
                ->where('id', $viewId)
                ->where('visitor_id', $visitorId)
                ->first();

            if ($view) {
                $updates = [
                    'last_active_at' => now(),
                    'is_verified' => true,
                ];

                if ($safeDelta > 0) {
                    $updates['duration_seconds'] = min(3600, (int) $view->duration_seconds + $safeDelta);
                }

                if ($userId !== null && $view->user_id === null) {
                    $updates['user_id'] = $userId;
                }

                if ($view->state_name === null && $geo['state_name'] !== null) {
                    $updates['country_code'] = $geo['country_code'];
                    $updates['state_name'] = $geo['state_name'];
                    $updates['city_name'] = $geo['city_name'];
                    $updates['latitude'] = $geo['latitude'];
                    $updates['longitude'] = $geo['longitude'];
                }

                $view->update($updates);
            }
        }

        VisitorPageView::query()
            ->where('visitor_id', $visitorId)
            ->where('is_verified', false)
            ->where('viewed_at', '>=', now()->subMinutes(30))
            ->update(['is_verified' => true]);

        if ($geo['state_name'] !== null) {
            VisitorPageView::query()
                ->where('visitor_id', $visitorId)
                ->whereNull('state_name')
                ->where('viewed_at', '>=', now()->subMinutes(30))
                ->update([
                    'country_code' => $geo['country_code'],
                    'state_name' => $geo['state_name'],
                    'city_name' => $geo['city_name'],
                    'latitude' => $geo['latitude'],
                    'longitude' => $geo['longitude'],
                ]);

            VisitorActivity::query()
                ->where('visitor_id', $visitorId)
                ->whereNull('state_name')
                ->where('occurred_at', '>=', now()->subMinutes(30))
                ->update([
                    'state_name' => $geo['state_name'],
                ]);
        }

        if ($categorySlug !== null && $categorySlug !== '' && $categorySlug !== 'all') {
            $cat = Category::query()->where('slug', $categorySlug)->first(['id', 'name']);
            if ($cat) {
                VisitorActivity::query()->create([
                    'visitor_id' => $visitorId,
                    'user_id' => $userId,
                    'category_id' => $cat->id,
                    'event_type' => 'category_filter',
                    'event_label' => 'Filtered homepage: '.$cat->name,
                    'path' => '/?category='.$catSlugSafe = urlencode($categorySlug),
                    'device_type' => $this->detectDevice($ua),
                    'state_name' => $geo['state_name'],
                    'occurred_at' => now(),
                ]);
            }
        }
    }

    /**
     * Record a discrete user activity event (search, add_to_cart, order_placed, login, register, price_request).
     *
     * @param  array<string, mixed>  $metadata
     */
    public function recordActivity(
        Request $request,
        string $eventType,
        ?string $label = null,
        ?int $productId = null,
        ?int $categoryId = null,
        array $metadata = []
    ): void {
        $ua = (string) $request->userAgent();
        if ($this->isAutomatedBot($ua)) {
            return;
        }

        $visitorId = (string) ($request->cookie('shv_vid') ?: ($request->hasSession() ? $request->session()->getId() : sha1($request->ip().'|'.$ua)));
        $ip = $this->resolveClientIp($request);
        $geo = $this->resolveGeoFromHeadersOrCache($request, $ip, false);

        VisitorActivity::query()->create([
            'visitor_id' => mb_substr($visitorId, 0, 64),
            'user_id' => $request->user()?->id,
            'product_id' => $productId,
            'category_id' => $categoryId,
            'event_type' => mb_substr($eventType, 0, 50),
            'event_label' => $label ? mb_substr($label, 0, 255) : null,
            'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
            'device_type' => $this->detectDevice($ua),
            'state_name' => $geo['state_name'],
            'metadata' => $metadata !== [] ? $metadata : null,
            'occurred_at' => now(),
        ]);
    }

    public function normalizeIndianState(?string $rawState): ?string
    {
        $state = trim((string) $rawState);
        if ($state === '') {
            return null;
        }

        $lower = strtolower($state);
        $aliases = [
            'orissa' => 'Odisha',
            'uttaranchal' => 'Uttarakhand',
            'national capital territory of delhi' => 'Delhi',
            'nct of delhi' => 'Delhi',
            'new delhi' => 'Delhi',
            'delhi' => 'Delhi',
            'pondicherry' => 'Puducherry',
            'puducherry' => 'Puducherry',
            'andaman and nicobar islands' => 'Andaman and Nicobar',
            'andaman & nicobar islands' => 'Andaman and Nicobar',
            'andaman and nicobar' => 'Andaman and Nicobar',
            'jammu & kashmir' => 'Jammu and Kashmir',
            'jammu and kashmir' => 'Jammu and Kashmir',
            'ladakh' => 'Jammu and Kashmir',
            'dadra and nagar haveli and daman and diu' => 'Dadra and Nagar Haveli',
            'dadra & nagar haveli' => 'Dadra and Nagar Haveli',
            'daman & diu' => 'Daman and Diu',
            'tamilnadu' => 'Tamil Nadu',
            'telengana' => 'Telangana',
        ];

        if (isset($aliases[$lower])) {
            return $aliases[$lower];
        }

        foreach (array_keys(self::INDIA_STATE_COORDS) as $canonical) {
            if (strtolower($canonical) === $lower) {
                return $canonical;
            }
        }

        return $state;
    }

    public function detectDevice(string $userAgent): string
    {
        if (preg_match('/ipad|tablet|playbook|silk|android(?!.*mobile)/i', $userAgent)) {
            return 'tablet';
        }
        if (preg_match('/mobile|iphone|ipod|blackberry|iemobile|opera mini|windows phone/i', $userAgent)) {
            return 'mobile';
        }

        return 'desktop';
    }

    public function detectBrowser(string $userAgent): string
    {
        return match (true) {
            str_contains($userAgent, 'Edg/') || str_contains($userAgent, 'Edge/') => 'Edge',
            str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') || str_contains($userAgent, 'FxiOS/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Other',
        };
    }

    public function detectOs(string $userAgent): string
    {
        return match (true) {
            str_contains($userAgent, 'Android') => 'Android',
            (bool) preg_match('/iPhone|iPad|iPod/i', $userAgent) => 'iOS',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS X') || str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Other',
        };
    }

    public function classifyReferrer(string $referrer, string $currentHost): string
    {
        if ($referrer === '') {
            return 'Direct';
        }

        $host = strtolower((string) parse_url($referrer, PHP_URL_HOST));
        if ($host === '' || $host === strtolower($currentHost)) {
            return 'Internal';
        }

        return match (true) {
            str_contains($host, 'google.') => 'Google',
            str_contains($host, 'whatsapp.') || str_contains($host, 'wa.me') => 'WhatsApp',
            str_contains($host, 'instagram.') => 'Instagram',
            str_contains($host, 'facebook.') || str_contains($host, 'fb.') => 'Facebook',
            str_contains($host, 'youtube.') || str_contains($host, 'youtu.be') => 'YouTube',
            str_contains($host, 'bing.') => 'Bing',
            default => $host,
        };
    }

    /**
     * @return array{country_code: ?string, state_name: ?string, city_name: ?string, latitude: ?float, longitude: ?float}
     */
    private function resolveGeoFromHeadersOrCache(Request $request, ?string $ip, bool $allowExternalLookup): array
    {
        if ($request->isFromTrustedProxy()) {
            $headerCountry = trim((string) ($request->header('CF-IPCountry') ?: $request->header('X-Geo-Country', '')));
            $headerRegion = trim((string) ($request->header('CF-Region') ?: $request->header('X-Geo-Region', '')));
            $headerCity = trim((string) ($request->header('CF-IPCity') ?: $request->header('X-Geo-City', '')));
            $headerLat = $request->header('CF-IPLatitude');
            $headerLon = $request->header('CF-IPLongitude');

            if ($headerRegion !== '') {
                $normalizedState = $this->normalizeIndianState($headerRegion);
                $coords = self::INDIA_STATE_COORDS[$normalizedState ?? ''] ?? null;

                return [
                    'country_code' => $headerCountry !== '' ? strtoupper($headerCountry) : 'IN',
                    'state_name' => $normalizedState,
                    'city_name' => $headerCity !== '' ? $headerCity : null,
                    'latitude' => is_numeric($headerLat) ? (float) $headerLat : ($coords['lat'] ?? null),
                    'longitude' => is_numeric($headerLon) ? (float) $headerLon : ($coords['lon'] ?? null),
                ];
            }
        }

        if ($ip === null || $ip === '') {
            return ['country_code' => null, 'state_name' => null, 'city_name' => null, 'latitude' => null, 'longitude' => null];
        }

        $cacheKey = 'shv_geo_'.sha1($ip);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        if (! $allowExternalLookup || ! $this->isPublicIp($ip)) {
            return ['country_code' => null, 'state_name' => null, 'city_name' => null, 'latitude' => null, 'longitude' => null];
        }

        try {
            $response = Http::timeout(1.5)
                ->acceptJson()
                ->get('http://ip-api.com/json/'.urlencode($ip), [
                    'fields' => 'status,countryCode,regionName,city,lat,lon',
                ]);

            if ($response->ok() && $response->json('status') === 'success') {
                $country = strtoupper((string) $response->json('countryCode', ''));
                $rawRegion = (string) $response->json('regionName', '');
                $state = $country === 'IN' ? $this->normalizeIndianState($rawRegion) : ($rawRegion !== '' ? $rawRegion : null);
                $lat = $response->json('lat');
                $lon = $response->json('lon');
                if ((! is_numeric($lat) || ! is_numeric($lon)) && $state !== null && isset(self::INDIA_STATE_COORDS[$state])) {
                    $lat = self::INDIA_STATE_COORDS[$state]['lat'];
                    $lon = self::INDIA_STATE_COORDS[$state]['lon'];
                }

                $geo = [
                    'country_code' => $country !== '' ? $country : null,
                    'state_name' => $state,
                    'city_name' => trim((string) $response->json('city', '')) ?: null,
                    'latitude' => is_numeric($lat) ? round((float) $lat, 6) : null,
                    'longitude' => is_numeric($lon) ? round((float) $lon, 6) : null,
                ];

                Cache::put($cacheKey, $geo, now()->addDays(7));

                return $geo;
            }
        } catch (\Throwable) {
            // Never disrupt visitor heartbeat if external geo API is unreachable
        }

        $empty = ['country_code' => null, 'state_name' => null, 'city_name' => null, 'latitude' => null, 'longitude' => null];
        Cache::put($cacheKey, $empty, now()->addHour());

        return $empty;
    }

    private function resolveClientIp(Request $request): ?string
    {
        if ($request->isFromTrustedProxy()) {
            $forwarded = trim((string) $request->header('CF-Connecting-IP', ''));
            if ($forwarded !== '' && filter_var($forwarded, FILTER_VALIDATE_IP)) {
                return $forwarded;
            }
        }

        $ip = $request->ip();

        return $ip ?: null;
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private function isAutomatedBot(string $userAgent): bool
    {
        $trimmed = trim($userAgent);
        if ($trimmed === '') {
            return true;
        }

        return (bool) preg_match(
            '/bot|crawl|spider|slurp|mediapartners|lighthouse|pingdom|curl|wget|python|http\.rb|httpx|aiohttp|go-http-client|axios|node-fetch|guzzle|java\/|postman|insomnia|headless|puppeteer|playwright|selenium|phantomjs|whatsapp|facebookexternalhit|facebot|telegram|discord|slack|uptimerobot|statuscake|gtmetrix|pagespeed|ahrefs|semrush|mj12|bytespider|gptbot|claudebot|petalbot|yandex|baidu|sogou|preview|check_http|monitor/i',
            $trimmed
        );
    }
}
