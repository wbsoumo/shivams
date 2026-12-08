<?php

namespace App\Http\Middleware;

use App\Services\LiveVisitorService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackLiveVisitor
{
    public function __construct(public LiveVisitorService $liveVisitors) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldTrack($request)) {
            return $next($request);
        }

        $existingCookie = (string) $request->cookie('shv_vid', '');
        $visitorId = $existingCookie !== '' ? $existingCookie : (string) Str::uuid();

        $this->liveVisitors->recordHit($request, $visitorId);

        $response = $next($request);

        if ($existingCookie === '') {
            $response->headers->setCookie(
                cookie('shv_vid', $visitorId, 60 * 24, '/', null, $request->isSecure(), true, false, 'Lax')
            );
        }

        return $response;
    }

    private function shouldTrack(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return false;
        }

        if ($request->is('admin', 'admin/*', 'api/*', 'up')) {
            return false;
        }

        return true;
    }
}
