<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\VisitorActivity;
use App\Models\VisitorPageView;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class AnalyticsDashboardService
{
    /**
     * Add-On datasets toggled from the "Add-On Data" modal.
     *
     * @var array<string, array{title: string, subtitle: string, icon: string, color: string}>
     */
    public const ADDON_DATASETS = [
        'top_time_users' => [
            'title' => 'Who Viewed Most Time',
            'subtitle' => 'Users & visitors ranked by total watch/browse duration & engagement',
            'icon' => 'fa-stopwatch',
            'color' => '#D91E2A',
        ],
        'user_activity' => [
            'title' => 'User Activity Explorer (Which User / Which Data)',
            'subtitle' => 'Granular timeline of exact pages, products, searches & cart actions per user',
            'icon' => 'fa-user-clock',
            'color' => '#5B21B6',
        ],
        'most_ordered_products' => [
            'title' => 'Most Ordered Products',
            'subtitle' => 'Top ordered SKUs ranked by total quantity, order count, customers & value',
            'icon' => 'fa-shopping-bag',
            'color' => '#DC2626',
        ],
        'category_interest' => [
            'title' => 'Category Interest & Demand',
            'subtitle' => 'Which product categories get the highest views & time spent',
            'icon' => 'fa-layer-group',
            'color' => '#0284C7',
        ],
        'hourly_traffic' => [
            'title' => 'Peak Hours Distribution (24h)',
            'subtitle' => 'Hourly visitor & page-view activity across the day',
            'icon' => 'fa-clock',
            'color' => '#D97706',
        ],
        'traffic_sources' => [
            'title' => 'Traffic Sources & Referrers',
            'subtitle' => 'Where visitors arrive from (Direct, Google, WhatsApp, Social)',
            'icon' => 'fa-share-alt',
            'color' => '#059669',
        ],
        'conversion_funnel' => [
            'title' => 'Conversion Funnel',
            'subtitle' => 'Visitors → Product Views → Add to Cart → Checkout → Orders',
            'icon' => 'fa-filter',
            'color' => '#7C3AED',
        ],
        'top_buyers' => [
            'title' => 'Top Wholesale Buyers & Repeat Customers',
            'subtitle' => 'Customers ranked by order frequency, pieces ordered, AOV & revenue',
            'icon' => 'fa-crown',
            'color' => '#B45309',
        ],
        'low_conversion_products' => [
            'title' => 'High-Interest / Low-Conversion Products',
            'subtitle' => 'Products with high views & watch time but low cart adds or zero orders',
            'icon' => 'fa-exclamation-circle',
            'color' => '#E11D48',
        ],
        'search_queries' => [
            'title' => 'Top Search Queries & Zero-Result Searches',
            'subtitle' => 'What models/SKUs buyers search for & unmet demand with 0 results',
            'icon' => 'fa-search',
            'color' => '#2563EB',
        ],
        'cart_abandonment' => [
            'title' => 'Cart Abandonment & Active Open Carts',
            'subtitle' => 'Users & guests with items sitting in cart awaiting order submission',
            'icon' => 'fa-shopping-cart',
            'color' => '#EA580C',
        ],
        'city_breakdown' => [
            'title' => 'City-Level Demand Drilldown',
            'subtitle' => 'City-by-city visitors, views & average engagement within states',
            'icon' => 'fa-city',
            'color' => '#0D9488',
        ],
        'new_vs_returning' => [
            'title' => 'New vs Returning Visitors Cohort',
            'subtitle' => 'First-time visitors vs returning buyers across your selected period',
            'icon' => 'fa-user-friends',
            'color' => '#4F46E5',
        ],
        'price_access_conversions' => [
            'title' => 'Price Access Requests vs Orders',
            'subtitle' => 'Price access approvals, pending requests & conversion into orders',
            'icon' => 'fa-key',
            'color' => '#7C3AED',
        ],
    ];

    public function __construct(
        public LiveVisitorService $liveVisitors,
        public VisitorTrackingService $trackingService
    ) {}

    /**
     * Resolve validated filter state including start/end Carbon bounds.
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     range: string,
     *     start_date: string,
     *     end_date: string,
     *     start: Carbon,
     *     end: Carbon,
     *     state: string,
     *     device: string,
     *     user_id: string,
     *     visitor_id: string,
     *     granularity: string,
     *     addons: list<string>
     * }
     */
    public function resolveFilters(array $input): array
    {
        $range = (string) ($input['range'] ?? 'weekly');
        if (! in_array($range, ['today', 'weekly', 'monthly', 'quarterly', 'custom'], true)) {
            $range = 'weekly';
        }

        $now = now();
        $end = $now->copy()->endOfDay();
        $start = match ($range) {
            'today' => $now->copy()->startOfDay(),
            'monthly' => $now->copy()->subDays(29)->startOfDay(),
            'quarterly' => $now->copy()->subDays(89)->startOfDay(),
            default => $now->copy()->subDays(6)->startOfDay(),
        };

        if ($range === 'custom') {
            try {
                $parsedStart = ! empty($input['start_date']) ? Carbon::parse((string) $input['start_date'])->startOfDay() : $now->copy()->subDays(6)->startOfDay();
                $parsedEnd = ! empty($input['end_date']) ? Carbon::parse((string) $input['end_date'])->endOfDay() : $now->copy()->endOfDay();
                if ($parsedStart->greaterThan($parsedEnd)) {
                    [$parsedStart, $parsedEnd] = [$parsedEnd->copy()->startOfDay(), $parsedStart->copy()->endOfDay()];
                }
                $start = $parsedStart;
                $end = $parsedEnd;
            } catch (\Throwable) {
                $range = 'weekly';
            }
        }

        $granularity = (string) ($input['granularity'] ?? ($range === 'quarterly' ? 'weekly' : 'daily'));
        if (! in_array($granularity, ['daily', 'weekly', 'monthly'], true)) {
            $granularity = 'daily';
        }

        $rawAddons = is_array($input['addons'] ?? null) ? $input['addons'] : [];
        $addons = array_values(array_unique(array_filter(
            $rawAddons,
            static fn ($key): bool => is_string($key) && isset(self::ADDON_DATASETS[$key])
        )));

        $device = (string) ($input['device'] ?? '');
        if (! in_array($device, ['', 'desktop', 'mobile', 'tablet'], true)) {
            $device = '';
        }

        $state = trim((string) ($input['state'] ?? ''));
        if ($state !== '') {
            $state = $this->trackingService->normalizeIndianState($state) ?? $state;
        }

        return [
            'range' => $range,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'start' => $start,
            'end' => $end,
            'state' => $state,
            'device' => $device,
            'user_id' => is_numeric($input['user_id'] ?? null) ? (string) ((int) $input['user_id']) : '',
            'visitor_id' => trim((string) ($input['visitor_id'] ?? '')),
            'granularity' => $granularity,
            'addons' => $addons,
        ];
    }

    /**
     * Build complete Power BI analytics payload (default datasets + requested add-on datasets).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDashboardData(array $filters, bool $includeAllAddons = false): array
    {
        $baseQuery = $this->baseViewQuery($filters);
        $kpis = $this->computeKpis(clone $baseQuery, $filters);
        $trend = $this->computeTrend(clone $baseQuery, $filters);
        $devices = $this->computeDevices(clone $baseQuery);
        $indiaMap = $this->computeIndiaStatesAndPoints(clone $baseQuery, $filters);
        $topPages = $this->computeTopPages(clone $baseQuery);
        $topProducts = $this->computeTopProducts(clone $baseQuery, $filters);

        $availableStates = $this->getAvailableStatesList();
        $trackedUsers = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'mobile', 'shop_name']);

        $enabledAddons = $includeAllAddons ? array_keys(self::ADDON_DATASETS) : ($filters['addons'] ?? []);
        $addonsData = [];

        if (in_array('top_time_users', $enabledAddons, true)) {
            $addonsData['top_time_users'] = $this->computeTopTimeUsers(clone $baseQuery);
        }
        if (in_array('user_activity', $enabledAddons, true)) {
            $addonsData['user_activity'] = $this->computeUserActivityLog($filters);
        }
        if (in_array('most_ordered_products', $enabledAddons, true)) {
            $addonsData['most_ordered_products'] = $this->computeMostOrderedProducts($filters);
        }
        if (in_array('category_interest', $enabledAddons, true)) {
            $addonsData['category_interest'] = $this->computeCategoryInterest(clone $baseQuery);
        }
        if (in_array('hourly_traffic', $enabledAddons, true)) {
            $addonsData['hourly_traffic'] = $this->computeHourlyTraffic(clone $baseQuery);
        }
        if (in_array('traffic_sources', $enabledAddons, true)) {
            $addonsData['traffic_sources'] = $this->computeTrafficSources(clone $baseQuery);
        }
        if (in_array('conversion_funnel', $enabledAddons, true)) {
            $addonsData['conversion_funnel'] = $this->computeConversionFunnel(clone $baseQuery, $filters);
        }
        if (in_array('top_buyers', $enabledAddons, true)) {
            $addonsData['top_buyers'] = $this->computeTopBuyers($filters);
        }
        if (in_array('low_conversion_products', $enabledAddons, true)) {
            $addonsData['low_conversion_products'] = $this->computeLowConversionProducts(clone $baseQuery, $filters);
        }
        if (in_array('search_queries', $enabledAddons, true)) {
            $addonsData['search_queries'] = $this->computeSearchQueries($filters);
        }
        if (in_array('cart_abandonment', $enabledAddons, true)) {
            $addonsData['cart_abandonment'] = $this->computeCartAbandonment($filters);
        }
        if (in_array('city_breakdown', $enabledAddons, true)) {
            $addonsData['city_breakdown'] = $this->computeCityBreakdown(clone $baseQuery);
        }
        if (in_array('new_vs_returning', $enabledAddons, true)) {
            $addonsData['new_vs_returning'] = $this->computeNewVsReturning(clone $baseQuery, $filters);
        }
        if (in_array('price_access_conversions', $enabledAddons, true)) {
            $addonsData['price_access_conversions'] = $this->computePriceAccessConversions($filters);
        }

        return [
            'filters' => $filters,
            'kpis' => $kpis,
            'trend' => $trend,
            'devices' => $devices,
            'india_states' => $indiaMap['states'],
            'india_points' => $indiaMap['points'],
            'unknown_location' => $indiaMap['unknown_location'],
            'available_states' => $availableStates,
            'tracked_users' => $trackedUsers,
            'top_pages' => $topPages,
            'top_products' => $topProducts,
            'addons' => $addonsData,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseViewQuery(array $filters): Builder
    {
        $query = VisitorPageView::query()
            ->where('is_verified', true)
            ->whereBetween('viewed_at', [$filters['start'], $filters['end']]);

        $this->applyStateFilter($query, (string) ($filters['state'] ?? ''));

        if (($filters['device'] ?? '') !== '') {
            $query->where('device_type', $filters['device']);
        }
        if (($filters['user_id'] ?? '') !== '') {
            $query->where('user_id', (int) $filters['user_id']);
        }
        if (($filters['visitor_id'] ?? '') !== '') {
            $query->where('visitor_id', $filters['visitor_id']);
        }

        return $query;
    }

    private function applyStateFilter(Builder $query, string $state): void
    {
        if ($state === '__unknown__') {
            $query->where(function (Builder $sub): void {
                $sub->whereNull('state_name')->orWhere('state_name', '');
            });

            return;
        }

        if ($state !== '') {
            $query->where('state_name', $state);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function computeKpis(Builder $query, array $filters): array
    {
        $agg = (clone $query)
            ->selectRaw('COUNT(*) as total_views')
            ->selectRaw('COUNT(DISTINCT visitor_id) as unique_visitors')
            ->selectRaw('COUNT(DISTINCT user_id) as logged_in_users')
            ->selectRaw('COALESCE(SUM(duration_seconds), 0) as total_duration')
            ->selectRaw('COALESCE(AVG(duration_seconds), 0) as avg_duration')
            ->first();

        $totalViews = (int) ($agg->total_views ?? 0);
        $uniqueVisitors = (int) ($agg->unique_visitors ?? 0);
        $totalDuration = (int) ($agg->total_duration ?? 0);
        $avgDuration = (int) round((float) ($agg->avg_duration ?? 0));

        $mobileViews = (clone $query)->where('device_type', 'mobile')->count();
        $desktopViews = (clone $query)->where('device_type', 'desktop')->count();
        $tabletViews = max(0, $totalViews - $mobileViews - $desktopViews);

        $mobileVisitors = (clone $query)->where('device_type', 'mobile')->distinct('visitor_id')->count('visitor_id');
        $desktopVisitors = (clone $query)->where('device_type', 'desktop')->distinct('visitor_id')->count('visitor_id');
        $tabletVisitors = (clone $query)->where('device_type', 'tablet')->distinct('visitor_id')->count('visitor_id');
        $deviceVisitorsTotal = $mobileVisitors + $desktopVisitors + $tabletVisitors;

        // Bounce rate: visitors with only 1 view in the filtered period
        $visitorCounts = (clone $query)
            ->selectRaw('visitor_id, COUNT(*) as cnt')
            ->groupBy('visitor_id')
            ->get();
        $singleViewVisitors = $visitorCounts->where('cnt', 1)->count();
        $bounceRate = $uniqueVisitors > 0 ? round(($singleViewVisitors / $uniqueVisitors) * 100, 1) : 0.0;

        $ordersQuery = Order::query()->whereBetween('created_at', [$filters['start'], $filters['end']]);
        if (($filters['user_id'] ?? '') !== '') {
            $ordersQuery->where('user_id', (int) $filters['user_id']);
        }
        $ordersCount = (clone $ordersQuery)->count();
        $ordersRevenue = (float) ((clone $ordersQuery)->sum('total_amount') ?? 0);

        $unverifiedExcluded = VisitorPageView::query()
            ->where('is_verified', false)
            ->whereBetween('viewed_at', [$filters['start'], $filters['end']])
            ->when(($filters['device'] ?? '') !== '', fn (Builder $q) => $q->where('device_type', $filters['device']))
            ->count();

        return [
            'live_visitors' => $this->liveVisitors->activeCount(),
            'total_views' => $totalViews,
            'unique_visitors' => $uniqueVisitors,
            'unverified_hits_excluded' => $unverifiedExcluded,
            'logged_in_users' => (int) ($agg->logged_in_users ?? 0),
            'total_duration_seconds' => $totalDuration,
            'avg_duration_seconds' => $avgDuration,
            'mobile_views' => $mobileViews,
            'desktop_views' => $desktopViews,
            'tablet_views' => $tabletViews,
            'mobile_visitors' => $mobileVisitors,
            'desktop_visitors' => $desktopVisitors,
            'tablet_visitors' => $tabletVisitors,
            'mobile_pct' => $deviceVisitorsTotal > 0 ? round(($mobileVisitors / $deviceVisitorsTotal) * 100, 1) : 0.0,
            'desktop_pct' => $deviceVisitorsTotal > 0 ? round(($desktopVisitors / $deviceVisitorsTotal) * 100, 1) : 0.0,
            'bounce_rate_pct' => $bounceRate,
            'orders_count' => $ordersCount,
            'orders_revenue' => $ordersRevenue,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{key: string, label: string, views: int, visitors: int, avg_duration: int}>
     */
    private function computeTrend(Builder $query, array $filters): array
    {
        $rows = $query->get(['visitor_id', 'duration_seconds', 'viewed_at']);
        $granularity = $filters['granularity'] ?? 'daily';

        $buckets = [];
        $cursor = $filters['start']->copy();
        while ($cursor->lessThanOrEqualTo($filters['end'])) {
            [$key, $label] = $this->bucketKeyAndLabel($cursor, $granularity);
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['key' => $key, 'label' => $label, 'views' => 0, 'visitors_set' => [], 'duration_sum' => 0];
            }
            $cursor = match ($granularity) {
                'monthly' => $cursor->addMonth()->startOfMonth(),
                'weekly' => $cursor->addWeek()->startOfWeek(),
                default => $cursor->addDay(),
            };
        }

        foreach ($rows as $row) {
            if (! $row->viewed_at) {
                continue;
            }
            [$key, $label] = $this->bucketKeyAndLabel($row->viewed_at, $granularity);
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['key' => $key, 'label' => $label, 'views' => 0, 'visitors_set' => [], 'duration_sum' => 0];
            }
            $buckets[$key]['views']++;
            $buckets[$key]['visitors_set'][$row->visitor_id] = true;
            $buckets[$key]['duration_sum'] += (int) $row->duration_seconds;
        }

        $result = [];
        foreach ($buckets as $bucket) {
            $views = $bucket['views'];
            $result[] = [
                'key' => $bucket['key'],
                'label' => $bucket['label'],
                'views' => $views,
                'visitors' => count($bucket['visitors_set']),
                'avg_duration' => $views > 0 ? (int) round($bucket['duration_sum'] / $views) : 0,
            ];
        }

        return $result;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function bucketKeyAndLabel(Carbon $date, string $granularity): array
    {
        return match ($granularity) {
            'monthly' => [$date->format('Y-m'), $date->format('M Y')],
            'weekly' => [$date->copy()->startOfWeek()->format('Y-m-d'), 'Wk '.$date->copy()->startOfWeek()->format('d M')],
            default => [$date->format('Y-m-d'), $date->format('d M')],
        };
    }

    /**
     * @return array{breakdown: list<array<string, mixed>>, browsers: list<array<string, mixed>>, os: list<array<string, mixed>>}
     */
    private function computeDevices(Builder $query): array
    {
        $totalViews = max(1, (clone $query)->count());

        $rawBreakdown = (clone $query)
            ->selectRaw('device_type, COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors, COALESCE(AVG(duration_seconds), 0) as avg_duration')
            ->groupBy('device_type')
            ->orderByDesc('visitors')
            ->orderByDesc('views')
            ->get();

        $totalDeviceVisitors = max(1, (int) $rawBreakdown->sum('visitors'));

        $breakdown = $rawBreakdown
            ->map(fn ($r): array => [
                'device' => ucfirst((string) $r->device_type),
                'device_key' => (string) $r->device_type,
                'views' => (int) $r->views,
                'visitors' => (int) $r->visitors,
                'pct' => round(((int) $r->visitors / $totalDeviceVisitors) * 100, 1),
                'avg_duration' => (int) round((float) $r->avg_duration),
            ])
            ->values()
            ->all();

        $browsers = (clone $query)
            ->selectRaw("COALESCE(NULLIF(browser, ''), 'Other') as browser_name, COUNT(DISTINCT visitor_id) as visitors, COUNT(*) as views")
            ->groupBy('browser_name')
            ->orderByDesc('visitors')
            ->limit(6)
            ->get()
            ->map(fn ($r): array => [
                'name' => (string) $r->browser_name,
                'views' => (int) $r->views,
                'visitors' => (int) $r->visitors,
                'pct' => round(((int) $r->visitors / $totalDeviceVisitors) * 100, 1),
            ])
            ->values()
            ->all();

        $os = (clone $query)
            ->selectRaw("COALESCE(NULLIF(os, ''), 'Other') as os_name, COUNT(DISTINCT visitor_id) as visitors, COUNT(*) as views")
            ->groupBy('os_name')
            ->orderByDesc('visitors')
            ->limit(6)
            ->get()
            ->map(fn ($r): array => [
                'name' => (string) $r->os_name,
                'views' => (int) $r->views,
                'visitors' => (int) $r->visitors,
                'pct' => round(((int) $r->visitors / $totalDeviceVisitors) * 100, 1),
            ])
            ->values()
            ->all();

        return [
            'breakdown' => $breakdown,
            'browsers' => $browsers,
            'os' => $os,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{states: list<array<string, mixed>>, points: list<array<string, mixed>>, unknown_location: ?array<string, mixed>}
     */
    private function computeIndiaStatesAndPoints(Builder $query, array $filters): array
    {
        $stateRows = (clone $query)
            ->whereNotNull('state_name')
            ->where('state_name', '!=', '')
            ->selectRaw('state_name, COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors, COALESCE(SUM(duration_seconds), 0) as total_duration, COALESCE(AVG(duration_seconds), 0) as avg_duration, AVG(latitude) as avg_lat, AVG(longitude) as avg_lon')
            ->groupBy('state_name')
            ->orderByDesc('visitors')
            ->orderByDesc('views')
            ->get();

        $states = $stateRows->map(function ($row): array {
            $name = (string) $row->state_name;
            $fallback = VisitorTrackingService::INDIA_STATE_COORDS[$name] ?? null;

            return [
                'state' => $name,
                'visitors' => (int) $row->visitors,
                'views' => (int) $row->views,
                'total_duration' => (int) $row->total_duration,
                'avg_duration' => (int) round((float) $row->avg_duration),
                'lat' => $row->avg_lat !== null ? round((float) $row->avg_lat, 4) : ($fallback['lat'] ?? null),
                'lon' => $row->avg_lon !== null ? round((float) $row->avg_lon, 4) : ($fallback['lon'] ?? null),
            ];
        })->values()->all();

        $unknownAgg = (clone $query)
            ->where(function (Builder $sub): void {
                $sub->whereNull('state_name')->orWhere('state_name', '');
            })
            ->selectRaw('COUNT(*) as views, COALESCE(SUM(duration_seconds), 0) as total_duration, COALESCE(AVG(duration_seconds), 0) as avg_duration')
            ->first();

        $unknownLocation = null;
        if ((int) ($unknownAgg->views ?? 0) > 0) {
            $mappedVisitorIds = (clone $query)
                ->whereNotNull('state_name')
                ->where('state_name', '!=', '')
                ->distinct()
                ->pluck('visitor_id')
                ->all();

            $unknownVisitors = (clone $query)
                ->where(function (Builder $sub): void {
                    $sub->whereNull('state_name')->orWhere('state_name', '');
                })
                ->when($mappedVisitorIds !== [], fn (Builder $q) => $q->whereNotIn('visitor_id', $mappedVisitorIds))
                ->distinct('visitor_id')
                ->count('visitor_id');

            $unknownLocation = [
                'state' => '__unknown__',
                'label' => 'Unknown / Outside India',
                'visitors' => $unknownVisitors,
                'views' => (int) ($unknownAgg->views ?? 0),
                'total_duration' => (int) ($unknownAgg->total_duration ?? 0),
                'avg_duration' => (int) round((float) ($unknownAgg->avg_duration ?? 0)),
            ];
        }

        // City-level / coordinate points for glowing dots on the India map
        $pointRows = (clone $query)
            ->whereNotNull('state_name')
            ->where('state_name', '!=', '')
            ->selectRaw("state_name, COALESCE(NULLIF(city_name, ''), state_name) as point_city, COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors, COALESCE(AVG(duration_seconds), 0) as avg_duration, AVG(latitude) as lat, AVG(longitude) as lon")
            ->groupBy('state_name', 'point_city')
            ->orderByDesc('visitors')
            ->orderByDesc('views')
            ->limit(60)
            ->get();

        $points = $pointRows->map(function ($row): ?array {
            $state = (string) $row->state_name;
            $fallback = VisitorTrackingService::INDIA_STATE_COORDS[$state] ?? null;
            $lat = $row->lat !== null ? (float) $row->lat : ($fallback['lat'] ?? null);
            $lon = $row->lon !== null ? (float) $row->lon : ($fallback['lon'] ?? null);
            if ($lat === null || $lon === null) {
                return null;
            }

            return [
                'city' => (string) $row->point_city,
                'state' => $state,
                'visitors' => (int) $row->visitors,
                'views' => (int) $row->views,
                'avg_duration' => (int) round((float) $row->avg_duration),
                'lat' => round($lat, 4),
                'lon' => round($lon, 4),
            ];
        })->filter()->values()->all();

        return [
            'states' => $states,
            'points' => $points,
            'unknown_location' => $unknownLocation,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function computeTopPages(Builder $query): array
    {
        return (clone $query)
            ->selectRaw('path, MAX(page_title) as page_title, MAX(page_type) as page_type, COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors, COALESCE(SUM(duration_seconds), 0) as total_duration, COALESCE(AVG(duration_seconds), 0) as avg_duration')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(15)
            ->get()
            ->map(fn ($r): array => [
                'path' => (string) $r->path,
                'title' => (string) ($r->page_title ?: $r->path),
                'page_type' => ucfirst((string) $r->page_type),
                'views' => (int) $r->views,
                'visitors' => (int) $r->visitors,
                'total_duration' => (int) $r->total_duration,
                'avg_duration' => (int) round((float) $r->avg_duration),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    private function computeTopProducts(Builder $query, array $filters): array
    {
        $rows = (clone $query)
            ->whereNotNull('product_id')
            ->selectRaw('product_id, COUNT(*) as views, COUNT(DISTINCT visitor_id) as viewers, COALESCE(SUM(duration_seconds), 0) as total_duration, COALESCE(AVG(duration_seconds), 0) as avg_duration')
            ->groupBy('product_id')
            ->orderByDesc('views')
            ->orderByDesc('total_duration')
            ->limit(15)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $productIds = $rows->pluck('product_id')->all();
        $productsById = Product::query()->with('category')->whereIn('id', $productIds)->get()->keyBy('id');

        $cartCounts = VisitorActivity::query()
            ->where('event_type', 'add_to_cart')
            ->whereIn('product_id', $productIds)
            ->whereBetween('occurred_at', [$filters['start'], $filters['end']])
            ->selectRaw('product_id, COUNT(*) as cart_adds')
            ->groupBy('product_id')
            ->pluck('cart_adds', 'product_id');

        return $rows->map(function ($row) use ($productsById, $cartCounts): array {
            $product = $productsById->get($row->product_id);

            return [
                'product_id' => (int) $row->product_id,
                'name' => $product?->name ?? 'Deleted Product #'.$row->product_id,
                'sku' => $product?->sku ?? '—',
                'model_number' => $product?->display_model_number ?? '—',
                'category' => $product?->category?->name ?? 'Uncategorized',
                'image_url' => $product?->image_url ?? asset('uploads/placeholders/product-default.svg'),
                'views' => (int) $row->views,
                'viewers' => (int) $row->viewers,
                'total_duration' => (int) $row->total_duration,
                'avg_duration' => (int) round((float) $row->avg_duration),
                'cart_adds' => (int) ($cartCounts[$row->product_id] ?? 0),
            ];
        })->values()->all();
    }

    /**
     * Add-On 1: Who Viewed Most Time (Registered Users + Anonymous Visitors).
     *
     * @return list<array<string, mixed>>
     */
    private function computeTopTimeUsers(Builder $query): array
    {
        $rows = (clone $query)
            ->selectRaw("CASE WHEN user_id IS NOT NULL THEN CONCAT('u:', user_id) ELSE CONCAT('v:', visitor_id) END as actor_key")
            ->selectRaw('MAX(user_id) as user_id, MAX(visitor_id) as visitor_id, COUNT(*) as views, COUNT(DISTINCT path) as unique_pages, COALESCE(SUM(duration_seconds), 0) as total_duration, COALESCE(AVG(duration_seconds), 0) as avg_duration, MAX(device_type) as device_type, MAX(state_name) as state_name, MAX(city_name) as city_name, MAX(last_active_at) as last_seen')
            ->groupBy('actor_key')
            ->orderByDesc('total_duration')
            ->orderByDesc('views')
            ->limit(25)
            ->get();

        $userIds = $rows->pluck('user_id')->filter()->unique()->values()->all();
        $usersById = $userIds !== [] ? User::query()->whereIn('id', $userIds)->get()->keyBy('id') : collect();

        return $rows->map(function ($row) use ($usersById): array {
            $user = $row->user_id ? $usersById->get($row->user_id) : null;

            return [
                'actor_type' => $user ? 'Registered User' : 'Guest Visitor',
                'user_id' => $user?->id,
                'visitor_id' => (string) $row->visitor_id,
                'display_name' => $user ? $user->name : 'Guest #'.substr((string) $row->visitor_id, 0, 8),
                'contact' => $user ? ($user->mobile ?: $user->email ?: ($user->shop_name ?: '—')) : 'Anonymous Cookie',
                'shop_name' => $user?->shop_name ?? '—',
                'views' => (int) $row->views,
                'unique_pages' => (int) $row->unique_pages,
                'total_duration' => (int) $row->total_duration,
                'avg_duration' => (int) round((float) $row->avg_duration),
                'device' => ucfirst((string) ($row->device_type ?? 'desktop')),
                'location' => trim(implode(', ', array_filter([(string) ($row->city_name ?? ''), (string) ($row->state_name ?? '')]))) ?: '—',
                'last_seen' => $row->last_seen ? Carbon::parse((string) $row->last_seen)->format('d M, h:i A') : '—',
            ];
        })->values()->all();
    }

    /**
     * Add-On 2: Which User Viewed Which Data (Activity Explorer).
     *
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    private function computeUserActivityLog(array $filters): array
    {
        $actQuery = VisitorActivity::query()
            ->with(['user:id,name,mobile,shop_name', 'product:id,name,sku', 'category:id,name'])
            ->whereBetween('occurred_at', [$filters['start'], $filters['end']]);

        $this->applyStateFilter($actQuery, (string) ($filters['state'] ?? ''));
        if (($filters['device'] ?? '') !== '') {
            $actQuery->where('device_type', $filters['device']);
        }
        if (($filters['user_id'] ?? '') !== '') {
            $actQuery->where('user_id', (int) $filters['user_id']);
        }
        if (($filters['visitor_id'] ?? '') !== '') {
            $actQuery->where('visitor_id', $filters['visitor_id']);
        }

        return $actQuery
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->map(function (VisitorActivity $act): array {
                return [
                    'occurred_at' => $act->occurred_at?->format('d M Y, h:i A') ?? '—',
                    'actor' => $act->user ? $act->user->name : 'Guest #'.substr($act->visitor_id, 0, 8),
                    'actor_contact' => $act->user ? ($act->user->mobile ?: $act->user->shop_name ?: 'Customer') : 'Guest',
                    'user_id' => $act->user_id,
                    'visitor_id' => $act->visitor_id,
                    'event_type' => ucwords(str_replace('_', ' ', $act->event_type)),
                    'event_label' => $act->event_label ?: ($act->product?->name ?? $act->path ?? '—'),
                    'product_sku' => $act->product?->sku,
                    'category' => $act->category?->name ?? '—',
                    'path' => $act->path ?? '—',
                    'device' => ucfirst((string) ($act->device_type ?: 'desktop')),
                    'state' => $act->state_name ?? '—',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Add-On: Most Ordered Products (ranked by quantity ordered, order count & value).
     *
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    private function computeMostOrderedProducts(array $filters): array
    {
        $orderItemQuery = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', [$filters['start'], $filters['end']]);

        if (($filters['user_id'] ?? '') !== '') {
            $orderItemQuery->where('orders.user_id', (int) $filters['user_id']);
        }
        if (($filters['state'] ?? '') !== '') {
            $orderItemQuery->whereRaw('LOWER(COALESCE(orders.state, "")) = ?', [strtolower((string) $filters['state'])]);
        }

        $rows = $orderItemQuery
            ->selectRaw('order_items.product_id, MAX(order_items.product_name) as product_name, MAX(order_items.sku) as sku, MAX(order_items.category_name) as category_name, MAX(order_items.unit) as unit, COUNT(DISTINCT order_items.order_id) as orders_count, COUNT(DISTINCT orders.user_id) as customers_count, COALESCE(SUM(order_items.quantity), 0) as total_quantity, COALESCE(SUM(order_items.line_total), 0) as total_value')
            ->groupBy('order_items.product_id', 'order_items.sku')
            ->orderByDesc('total_quantity')
            ->orderByDesc('orders_count')
            ->limit(25)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $productIds = $rows->pluck('product_id')->filter()->unique()->values()->all();
        $productsById = $productIds !== []
            ? Product::query()->with('category')->whereIn('id', $productIds)->get()->keyBy('id')
            : collect();

        $viewsByProduct = $productIds !== []
            ? VisitorPageView::query()
                ->where('is_verified', true)
                ->whereIn('product_id', $productIds)
                ->whereBetween('viewed_at', [$filters['start'], $filters['end']])
                ->selectRaw('product_id, COUNT(*) as views_count')
                ->groupBy('product_id')
                ->pluck('views_count', 'product_id')
            : collect();

        return $rows->map(function ($row) use ($productsById, $viewsByProduct): array {
            $product = $row->product_id ? $productsById->get($row->product_id) : null;

            return [
                'product_id' => $row->product_id ? (int) $row->product_id : null,
                'name' => $product?->name ?? (string) $row->product_name,
                'sku' => $product?->sku ?? (string) $row->sku,
                'category' => $product?->category?->name ?? (string) ($row->category_name ?: 'Uncategorized'),
                'unit' => $product?->unit ?? (string) ($row->unit ?: 'Piece'),
                'image_url' => $product?->image_url ?? asset('uploads/placeholders/product-default.svg'),
                'orders_count' => (int) $row->orders_count,
                'customers_count' => (int) $row->customers_count,
                'total_quantity' => (int) $row->total_quantity,
                'total_value' => round((float) $row->total_value, 2),
                'views_count' => $row->product_id ? (int) ($viewsByProduct[$row->product_id] ?? 0) : 0,
            ];
        })->values()->all();
    }

    /**
     * Add-On 3: Category Interest Breakdown.
     *
     * @return list<array<string, mixed>>
     */
    private function computeCategoryInterest(Builder $query): array
    {
        $rows = (clone $query)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors, COALESCE(SUM(duration_seconds), 0) as total_duration, COALESCE(AVG(duration_seconds), 0) as avg_duration')
            ->groupBy('category_id')
            ->orderByDesc('views')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $cats = Category::query()->whereIn('id', $rows->pluck('category_id')->all())->get()->keyBy('id');

        return $rows->map(fn ($r): array => [
            'category' => $cats->get($r->category_id)?->name ?? 'Category #'.$r->category_id,
            'views' => (int) $r->views,
            'visitors' => (int) $r->visitors,
            'total_duration' => (int) $r->total_duration,
            'avg_duration' => (int) round((float) $r->avg_duration),
        ])->values()->all();
    }

    /**
     * Add-On 4: Hourly Traffic Distribution (00:00 - 23:00).
     *
     * @return list<array{hour: int, label: string, views: int, visitors: int}>
     */
    private function computeHourlyTraffic(Builder $query): array
    {
        $rows = (clone $query)->get(['visitor_id', 'viewed_at']);
        $hours = [];
        for ($h = 0; $h < 24; $h++) {
            $hours[$h] = ['hour' => $h, 'label' => str_pad((string) $h, 2, '0', STR_PAD_LEFT).':00', 'views' => 0, 'visitors_set' => []];
        }

        foreach ($rows as $row) {
            if (! $row->viewed_at) {
                continue;
            }
            $h = (int) $row->viewed_at->format('G');
            $hours[$h]['views']++;
            $hours[$h]['visitors_set'][$row->visitor_id] = true;
        }

        return array_values(array_map(fn (array $b): array => [
            'hour' => $b['hour'],
            'label' => $b['label'],
            'views' => $b['views'],
            'visitors' => count($b['visitors_set']),
        ], $hours));
    }

    /**
     * Add-On 5: Traffic Sources & Referrers.
     *
     * @return list<array<string, mixed>>
     */
    private function computeTrafficSources(Builder $query): array
    {
        $total = max(1, (clone $query)->count());

        return (clone $query)
            ->selectRaw("COALESCE(NULLIF(referrer_source, ''), 'Direct') as source_name, COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors, COALESCE(AVG(duration_seconds), 0) as avg_duration")
            ->groupBy('source_name')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($r): array => [
                'source' => (string) $r->source_name,
                'views' => (int) $r->views,
                'visitors' => (int) $r->visitors,
                'pct' => round(((int) $r->views / $total) * 100, 1),
                'avg_duration' => (int) round((float) $r->avg_duration),
            ])
            ->values()
            ->all();
    }

    /**
     * Add-On 6: Visitor-to-Order Conversion Funnel.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{stage: string, count: int, pct: float}>
     */
    private function computeConversionFunnel(Builder $query, array $filters): array
    {
        $uniqueVisitors = (clone $query)->distinct('visitor_id')->count('visitor_id');
        $productViewers = (clone $query)->whereNotNull('product_id')->distinct('visitor_id')->count('visitor_id');

        $actBase = VisitorActivity::query()->whereBetween('occurred_at', [$filters['start'], $filters['end']]);
        $this->applyStateFilter($actBase, (string) ($filters['state'] ?? ''));
        if (($filters['device'] ?? '') !== '') {
            $actBase->where('device_type', $filters['device']);
        }

        $cartAdders = (clone $actBase)->where('event_type', 'add_to_cart')->distinct('visitor_id')->count('visitor_id');
        $checkoutVisitors = (clone $query)->where('page_type', 'checkout')->distinct('visitor_id')->count('visitor_id');
        $ordersPlaced = Order::query()->whereBetween('created_at', [$filters['start'], $filters['end']])->count();

        $top = max(1, $uniqueVisitors);

        return [
            ['stage' => 'Unique Visitors', 'count' => $uniqueVisitors, 'pct' => $uniqueVisitors > 0 ? 100.0 : 0.0],
            ['stage' => 'Viewed a Product', 'count' => $productViewers, 'pct' => round(($productViewers / $top) * 100, 1)],
            ['stage' => 'Added to Cart', 'count' => $cartAdders, 'pct' => round(($cartAdders / $top) * 100, 1)],
            ['stage' => 'Reached Checkout', 'count' => $checkoutVisitors, 'pct' => round(($checkoutVisitors / $top) * 100, 1)],
            ['stage' => 'Orders Placed', 'count' => $ordersPlaced, 'pct' => round(($ordersPlaced / $top) * 100, 1)],
        ];
    }

    /**
     * Add-On 7: Top Wholesale Buyers & Repeat Customers.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    private function computeTopBuyers(array $filters): array
    {
        $ordersQuery = Order::query()
            ->with('user:id,name,shop_name,mobile,city,state')
            ->whereBetween('created_at', [$filters['start'], $filters['end']]);

        if (($filters['user_id'] ?? '') !== '') {
            $ordersQuery->where('user_id', (int) $filters['user_id']);
        }
        if (($filters['state'] ?? '') !== '') {
            $ordersQuery->whereRaw('LOWER(COALESCE(state, "")) = ?', [strtolower((string) $filters['state'])]);
        }

        $orders = $ordersQuery->orderByDesc('created_at')->get();
        if ($orders->isEmpty()) {
            return [];
        }

        $grouped = $orders->groupBy(fn (Order $o): string => $o->user_id ? 'u:'.$o->user_id : 'm:'.$o->mobile);

        return $grouped->map(function ($userOrders): array {
            /** @var Order $latest */
            $latest = $userOrders->first();
            $user = $latest->user;
            $ordersCount = $userOrders->count();
            $totalQty = (int) $userOrders->sum('total_quantity');
            $totalValue = round((float) $userOrders->sum('total_amount'), 2);
            $location = trim(implode(', ', array_filter([
                (string) ($latest->city ?: ($user?->city ?? '')),
                (string) ($latest->state ?: ($user?->state ?? '')),
            ]))) ?: '—';

            return [
                'user_id' => $latest->user_id,
                'customer_name' => $user?->name ?? $latest->customer_name,
                'shop_name' => $user?->shop_name ?? ($latest->shop_name ?: '—'),
                'mobile' => $user?->mobile ?? $latest->mobile,
                'location' => $location,
                'orders_count' => $ordersCount,
                'is_repeat' => $ordersCount > 1,
                'total_quantity' => $totalQty,
                'total_value' => $totalValue,
                'avg_order_value' => $ordersCount > 0 ? round($totalValue / $ordersCount, 2) : 0.0,
                'last_order_at' => $latest->created_at?->format('d M Y, h:i A') ?? '—',
            ];
        })
            ->sortByDesc('total_quantity')
            ->sortByDesc('orders_count')
            ->take(25)
            ->values()
            ->all();
    }

    /**
     * Add-On 8: High-Interest / Low-Conversion Products (high views/time, low or zero orders).
     *
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    private function computeLowConversionProducts(Builder $query, array $filters): array
    {
        $viewRows = (clone $query)
            ->whereNotNull('product_id')
            ->selectRaw('product_id, COUNT(*) as views, COUNT(DISTINCT visitor_id) as viewers, COALESCE(SUM(duration_seconds), 0) as total_duration, COALESCE(AVG(duration_seconds), 0) as avg_duration')
            ->groupBy('product_id')
            ->orderByDesc('views')
            ->limit(40)
            ->get();

        if ($viewRows->isEmpty()) {
            return [];
        }

        $productIds = $viewRows->pluck('product_id')->all();
        $productsById = Product::query()->with('category')->whereIn('id', $productIds)->get()->keyBy('id');

        $cartCounts = VisitorActivity::query()
            ->where('event_type', 'add_to_cart')
            ->whereIn('product_id', $productIds)
            ->whereBetween('occurred_at', [$filters['start'], $filters['end']])
            ->selectRaw('product_id, COUNT(*) as cart_adds')
            ->groupBy('product_id')
            ->pluck('cart_adds', 'product_id');

        $orderedQtyByProduct = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('order_items.product_id', $productIds)
            ->whereBetween('orders.created_at', [$filters['start'], $filters['end']])
            ->selectRaw('order_items.product_id, COALESCE(SUM(order_items.quantity), 0) as ordered_qty, COUNT(DISTINCT order_items.order_id) as orders_count')
            ->groupBy('order_items.product_id')
            ->get()
            ->keyBy('product_id');

        return $viewRows->map(function ($row) use ($productsById, $cartCounts, $orderedQtyByProduct): array {
            $product = $productsById->get($row->product_id);
            $ord = $orderedQtyByProduct->get($row->product_id);
            $views = (int) $row->views;
            $viewers = max(1, (int) $row->viewers);
            $cartAdds = (int) ($cartCounts[$row->product_id] ?? 0);
            $ordersCount = (int) ($ord->orders_count ?? 0);
            $orderedQty = (int) ($ord->ordered_qty ?? 0);

            return [
                'product_id' => (int) $row->product_id,
                'name' => $product?->name ?? 'Product #'.$row->product_id,
                'sku' => $product?->sku ?? '—',
                'category' => $product?->category?->name ?? 'Uncategorized',
                'stock' => (int) ($product?->stock ?? 0),
                'views' => $views,
                'viewers' => (int) $row->viewers,
                'avg_duration' => (int) round((float) $row->avg_duration),
                'cart_adds' => $cartAdds,
                'orders_count' => $ordersCount,
                'ordered_qty' => $orderedQty,
                'conversion_pct' => round(($ordersCount / $viewers) * 100, 1),
            ];
        })
            ->sortBy([
                ['orders_count', 'asc'],
                ['conversion_pct', 'asc'],
                ['views', 'desc'],
            ])
            ->take(20)
            ->values()
            ->all();
    }

    /**
     * Add-On 9: Top Search Queries & Zero-Result Searches.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    private function computeSearchQueries(array $filters): array
    {
        $query = VisitorActivity::query()
            ->where('event_type', 'search')
            ->whereBetween('occurred_at', [$filters['start'], $filters['end']]);

        $this->applyStateFilter($query, (string) ($filters['state'] ?? ''));
        if (($filters['device'] ?? '') !== '') {
            $query->where('device_type', $filters['device']);
        }
        if (($filters['user_id'] ?? '') !== '') {
            $query->where('user_id', (int) $filters['user_id']);
        }
        if (($filters['visitor_id'] ?? '') !== '') {
            $query->where('visitor_id', $filters['visitor_id']);
        }

        $events = $query->orderByDesc('occurred_at')->get();
        if ($events->isEmpty()) {
            return [];
        }

        $buckets = [];
        foreach ($events as $event) {
            $meta = is_array($event->metadata) ? $event->metadata : [];
            $term = trim((string) ($meta['q'] ?? preg_replace('/^Searched:\s*/i', '', (string) $event->event_label)));
            if ($term === '') {
                continue;
            }
            $key = strtolower($term);
            $resultsCount = isset($meta['results_count']) && is_numeric($meta['results_count'])
                ? (int) $meta['results_count']
                : null;

            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'query' => $term,
                    'searches_count' => 0,
                    'searchers' => [],
                    'zero_result_count' => 0,
                    'last_results_count' => $resultsCount,
                    'last_searched_at' => $event->occurred_at?->format('d M Y, h:i A') ?? '—',
                ];
            }

            $buckets[$key]['searches_count']++;
            $buckets[$key]['searchers'][$event->visitor_id] = true;
            if ($resultsCount === 0) {
                $buckets[$key]['zero_result_count']++;
            }
        }

        return collect($buckets)
            ->map(fn (array $b): array => [
                'query' => $b['query'],
                'searches_count' => $b['searches_count'],
                'unique_searchers' => count($b['searchers']),
                'zero_result_count' => $b['zero_result_count'],
                'last_results_count' => $b['last_results_count'],
                'last_searched_at' => $b['last_searched_at'],
            ])
            ->sortByDesc('searches_count')
            ->take(25)
            ->values()
            ->all();
    }

    /**
     * Add-On 10: Cart Abandonment & Active Open Carts.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    private function computeCartAbandonment(array $filters): array
    {
        $cartQuery = Cart::query()
            ->with(['user:id,name,shop_name,mobile,city,state', 'items.product:id,name,sku,price'])
            ->whereHas('items')
            ->where('updated_at', '<=', $filters['end']);

        if (($filters['user_id'] ?? '') !== '') {
            $cartQuery->where('user_id', (int) $filters['user_id']);
        }
        if (($filters['state'] ?? '') !== '') {
            $stateLower = strtolower((string) $filters['state']);
            $cartQuery->whereHas('user', fn (Builder $uq) => $uq->whereRaw('LOWER(COALESCE(state, "")) = ?', [$stateLower]));
        }

        return $cartQuery
            ->orderByDesc('updated_at')
            ->limit(25)
            ->get()
            ->map(function (Cart $cart): array {
                $user = $cart->user;
                $items = $cart->items->filter(fn ($i) => $i->product !== null);
                $totalQty = (int) $items->sum('quantity');
                $estValue = round((float) $items->sum(fn ($i): float => ((float) ($i->product?->price ?? 0)) * (int) $i->quantity), 2);
                $topItems = $items->take(3)->map(fn ($i): string => ($i->product?->name ?? 'Item').' ('.$i->quantity.')')->implode(', ');
                $location = $user
                    ? (trim(implode(', ', array_filter([(string) ($user->city ?? ''), (string) ($user->state ?? '')]))) ?: '—')
                    : '—';

                return [
                    'cart_id' => $cart->id,
                    'user_id' => $user?->id,
                    'customer_name' => $user ? $user->name : 'Guest Session',
                    'shop_name' => $user?->shop_name ?? '—',
                    'mobile' => $user?->mobile ?? '—',
                    'location' => $location,
                    'items_count' => $items->count(),
                    'total_quantity' => $totalQty,
                    'estimated_value' => $estValue,
                    'top_items' => $topItems !== '' ? $topItems : '—',
                    'updated_at' => $cart->updated_at?->format('d M Y, h:i A') ?? '—',
                ];
            })
            ->filter(fn (array $row): bool => $row['items_count'] > 0)
            ->values()
            ->all();
    }

    /**
     * Add-On 11: City-Level Demand Drilldown within States.
     *
     * @return list<array<string, mixed>>
     */
    private function computeCityBreakdown(Builder $query): array
    {
        return (clone $query)
            ->whereNotNull('city_name')
            ->where('city_name', '!=', '')
            ->selectRaw('city_name, COALESCE(state_name, "—") as state_label, COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors, COALESCE(SUM(duration_seconds), 0) as total_duration, COALESCE(AVG(duration_seconds), 0) as avg_duration')
            ->groupBy('city_name', 'state_label')
            ->orderByDesc('visitors')
            ->orderByDesc('views')
            ->limit(30)
            ->get()
            ->map(fn ($r): array => [
                'city' => (string) $r->city_name,
                'state' => (string) $r->state_label,
                'visitors' => (int) $r->visitors,
                'views' => (int) $r->views,
                'total_duration' => (int) $r->total_duration,
                'avg_duration' => (int) round((float) $r->avg_duration),
            ])
            ->values()
            ->all();
    }

    /**
     * Add-On 12: New vs Returning Visitors Cohort.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function computeNewVsReturning(Builder $query, array $filters): array
    {
        $periodRows = (clone $query)->get(['visitor_id', 'duration_seconds', 'viewed_at']);
        if ($periodRows->isEmpty()) {
            return [
                'new_visitors' => 0,
                'returning_visitors' => 0,
                'new_pct' => 0.0,
                'returning_pct' => 0.0,
                'new_views' => 0,
                'returning_views' => 0,
                'new_avg_duration' => 0,
                'returning_avg_duration' => 0,
                'series' => [],
            ];
        }

        $visitorIds = $periodRows->pluck('visitor_id')->unique()->values()->all();
        $priorVisitorSet = VisitorPageView::query()
            ->where('is_verified', true)
            ->whereIn('visitor_id', $visitorIds)
            ->where('viewed_at', '<', $filters['start'])
            ->distinct()
            ->pluck('visitor_id')
            ->flip()
            ->all();

        $newVisitors = [];
        $returningVisitors = [];
        $newViews = 0;
        $returningViews = 0;
        $newDurSum = 0;
        $returningDurSum = 0;
        $buckets = [];
        $granularity = $filters['granularity'] ?? 'daily';

        foreach ($periodRows as $row) {
            $isReturning = isset($priorVisitorSet[$row->visitor_id]);
            if ($isReturning) {
                $returningVisitors[$row->visitor_id] = true;
                $returningViews++;
                $returningDurSum += (int) $row->duration_seconds;
            } else {
                $newVisitors[$row->visitor_id] = true;
                $newViews++;
                $newDurSum += (int) $row->duration_seconds;
            }

            if ($row->viewed_at) {
                [$bKey, $bLabel] = $this->bucketKeyAndLabel($row->viewed_at, $granularity);
                if (! isset($buckets[$bKey])) {
                    $buckets[$bKey] = ['label' => $bLabel, 'new_set' => [], 'ret_set' => []];
                }
                if ($isReturning) {
                    $buckets[$bKey]['ret_set'][$row->visitor_id] = true;
                } else {
                    $buckets[$bKey]['new_set'][$row->visitor_id] = true;
                }
            }
        }

        $newCount = count($newVisitors);
        $retCount = count($returningVisitors);
        $totalCohorts = max(1, $newCount + $retCount);

        $series = array_values(array_map(fn (array $b): array => [
            'label' => $b['label'],
            'new_visitors' => count($b['new_set']),
            'returning_visitors' => count($b['ret_set']),
        ], $buckets));

        return [
            'new_visitors' => $newCount,
            'returning_visitors' => $retCount,
            'new_pct' => round(($newCount / $totalCohorts) * 100, 1),
            'returning_pct' => round(($retCount / $totalCohorts) * 100, 1),
            'new_views' => $newViews,
            'returning_views' => $returningViews,
            'new_avg_duration' => $newViews > 0 ? (int) round($newDurSum / $newViews) : 0,
            'returning_avg_duration' => $returningViews > 0 ? (int) round($returningDurSum / $returningViews) : 0,
            'series' => $series,
        ];
    }

    /**
     * Add-On 13: Price Access Requests vs Order Conversions.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function computePriceAccessConversions(array $filters): array
    {
        $userQuery = User::query()
            ->where('role', 'customer')
            ->whereNotNull('price_access_requested_at')
            ->whereBetween('price_access_requested_at', [$filters['start'], $filters['end']]);

        if (($filters['user_id'] ?? '') !== '') {
            $userQuery->where('id', (int) $filters['user_id']);
        }
        if (($filters['state'] ?? '') !== '') {
            $userQuery->whereRaw('LOWER(COALESCE(state, "")) = ?', [strtolower((string) $filters['state'])]);
        }

        $requesters = $userQuery
            ->withCount('orders')
            ->withSum('orders', 'total_amount')
            ->orderByDesc('price_access_requested_at')
            ->limit(40)
            ->get();

        $requested = $requesters->count();
        $approved = $requesters->where('price_access', true)->count();
        $pending = $requested - $approved;
        $converted = $requesters->filter(fn (User $u): bool => (int) ($u->orders_count ?? 0) > 0)->count();

        return [
            'summary' => [
                'requested' => $requested,
                'approved' => $approved,
                'pending' => $pending,
                'converted' => $converted,
                'conversion_pct' => $requested > 0 ? round(($converted / $requested) * 100, 1) : 0.0,
            ],
            'rows' => $requesters->map(fn (User $u): array => [
                'user_id' => $u->id,
                'name' => $u->name,
                'shop_name' => $u->shop_name ?: '—',
                'mobile' => $u->mobile ?: '—',
                'state' => $u->state ?: '—',
                'status' => $u->price_access ? 'Approved' : 'Pending',
                'price_tier' => strtoupper((string) ($u->price_tier ?: 'wp')),
                'requested_at' => $u->price_access_requested_at?->format('d M Y, h:i A') ?? '—',
                'orders_count' => (int) ($u->orders_count ?? 0),
                'total_value' => round((float) ($u->orders_sum_total_amount ?? 0), 2),
            ])->values()->all(),
        ];
    }

    /**
     * Return sorted list of all Indian states (canonical + any recorded in DB) for the State filter dropdown.
     *
     * @return list<string>
     */
    private function getAvailableStatesList(): array
    {
        $recorded = VisitorPageView::query()
            ->where('is_verified', true)
            ->whereNotNull('state_name')
            ->where('state_name', '!=', '')
            ->distinct()
            ->pluck('state_name')
            ->all();

        $all = array_unique(array_merge(array_keys(VisitorTrackingService::INDIA_STATE_COORDS), $recorded));
        sort($all);

        return array_values($all);
    }

    public static function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0s';
        }
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return "{$hours}h {$minutes}m";
        }
        if ($minutes > 0) {
            return "{$minutes}m {$secs}s";
        }

        return "{$secs}s";
    }
}
