<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LiveVisitorService
{
    public const CACHE_KEY = 'shv_live_visitors_v1';

    public const ACTIVE_WINDOW_SECONDS = 180;

    /**
     * Record a hit for a unique storefront visitor and return the current active unique count.
     */
    public function recordHit(Request $request, ?string $visitorToken = null): int
    {
        $ua = (string) $request->userAgent();
        if ($this->isAutomatedBot($ua)) {
            return $this->activeCount();
        }

        $now = now()->timestamp;
        $visitors = $this->prunedVisitors($now);

        $identity = $visitorToken
            ?: (string) ($request->cookie('shv_vid')
                ?: ($request->hasSession() ? $request->session()->getId() : '')
                ?: ($request->ip().'|'.substr($ua, 0, 120)));

        $key = sha1($identity);
        $visitors[$key] = $now;

        Cache::put(self::CACHE_KEY, $visitors, now()->addMinutes(10));

        return count($visitors);
    }

    /**
     * Return the current count of active unique storefront visitors.
     */
    public function activeCount(): int
    {
        $now = now()->timestamp;
        $raw = Cache::get(self::CACHE_KEY, []);
        if (! is_array($raw)) {
            return 0;
        }

        $visitors = $this->prunedVisitors($now);
        if (count($visitors) !== count($raw)) {
            Cache::put(self::CACHE_KEY, $visitors, now()->addMinutes(10));
        }

        return count($visitors);
    }

    /**
     * @return array<string, int>
     */
    private function prunedVisitors(int $now): array
    {
        $raw = Cache::get(self::CACHE_KEY, []);
        if (! is_array($raw)) {
            return [];
        }

        $cutoff = $now - self::ACTIVE_WINDOW_SECONDS;
        $active = [];

        foreach ($raw as $key => $lastSeen) {
            if (is_string($key) && is_numeric($lastSeen) && (int) $lastSeen >= $cutoff) {
                $active[$key] = (int) $lastSeen;
            }
        }

        return $active;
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
