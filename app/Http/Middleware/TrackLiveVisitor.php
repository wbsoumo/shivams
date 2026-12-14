<?php

namespace App\Http\Middleware;

use App\Services\LiveVisitorService;
use App\Services\VisitorTrackingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackLiveVisitor
{
    public function __construct(
        public LiveVisitorService $liveVisitors,
        public VisitorTrackingService $visitorTracking
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldTrack($request)) {
            return $next($request);
        }

        $existingCookie = (string) $request->cookie('shv_vid', '');
        $visitorId = $existingCookie !== ''
            ? mb_substr($existingCookie, 0, 64)
            : ($this->visitorTracking->findRecentVisitorIdForFingerprint($request) ?: (string) Str::uuid());

        if ($existingCookie !== '') {
            $this->liveVisitors->recordHit($request, $visitorId);
        }

        try {
            $view = $this->visitorTracking->recordPageView($request, $visitorId);
            if ($view) {
                $request->attributes->set('analytics_view_id', $view->id);
            }
        } catch (\Throwable) {
            // Never block storefront rendering if analytics tables are unavailable
        }

        $response = $next($request);

        if ($existingCookie === '') {
            $response->headers->setCookie(
                cookie('shv_vid', $visitorId, 60 * 24 * 90, '/', null, $request->isSecure(), true, false, 'Lax')
            );
        }

        return $response;
    }

    private function shouldTrack(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return false;
        }

        if ($request->is('admin', 'admin/*', 'api/*', 'up', '.well-known/*', 'wp-*', 'storage/*', 'uploads/*')) {
            return false;
        }

        if ($request->route() === null) {
            return false;
        }

        $path = strtolower($request->path());
        if (preg_match('/\.(?:css|js|map|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|eot|txt|xml|json|php)$/i', $path)) {
            return false;
        }

        return true;
    }
}
