<?php

namespace App\Http\Middleware;

use App\Support\ApplicationCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Keeps rendered public HTML pages in the Laravel cache (up to 48 h).
 *
 * A page is kept for the `s-maxage` its controller sent, never longer than
 * `performance.html_cache_ttl`. Pages that show today's prayer times, or any
 * other date-dependent content, send an `s-maxage` that ends at the next local
 * midnight, so a cached copy can never show the previous day's times. A
 * response without `s-maxage` is not cached.
 *
 * Only anonymous GET requests are cached, and only 200 responses without
 * cookies. Unknown query strings bypass the cache, so random parameters cannot
 * fill the store. Tracking parameters are ignored in the key.
 */
class CachePublicHtml
{
    private const KEPT_QUERY_KEYS = ['lang', 'page'];

    private const TRACKING_QUERY_KEYS = ['gclid', 'fbclid', 'msclkid', 'dclid', 'yclid', 'ref', 'source', '_ga', '_gl', 'mc_cid', 'mc_eid'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('performance.html_cache_enabled') || ! $this->isCacheableRequest($request)) {
            return $this->tag($next($request), 'BYPASS');
        }

        $query = $this->cacheableQuery($request);
        if ($query === null) {
            return $this->tag($next($request), 'BYPASS');
        }

        $store = Cache::store(config('performance.html_cache_store') ?: null);
        $key = ApplicationCache::publicHtmlKey($request->getHost(), $request->getPathInfo(), $query, app()->getLocale());
        // Retire only Moroccan timetable HTML generated under the old timezone rules.
        if ($request->route('countryCode') === 'MA') {
            $key .= ':tz2026c';
        }
        $cached = $store->get($key);

        if (is_array($cached) && isset($cached['body'], $cached['status'], $cached['headers'], $cached['expires_at'])) {
            $body = @gzdecode($cached['body']);
            $remaining = (int) $cached['expires_at'] - now()->getTimestamp();
            if ($body !== false && $remaining > 0) {
                $response = response($body, $cached['status'], $cached['headers']);
                $this->setBrowserHeaders($response, $remaining);
                $response->isNotModified($request);

                return $this->tag($response, 'HIT');
            }
        }

        $response = $next($request);
        $ttl = $this->ttlFor($response);
        if ($ttl === null) {
            return $this->tag($response, 'BYPASS');
        }

        $response->setEtag(md5((string) $response->getContent()));
        $store->put($key, [
            'body' => gzencode((string) $response->getContent(), 6),
            'status' => $response->getStatusCode(),
            'headers' => $this->storedHeaders($response),
            'expires_at' => now()->getTimestamp() + $ttl,
        ], $ttl);

        $this->setBrowserHeaders($response, $ttl);
        $response->isNotModified($request);

        return $this->tag($response, 'MISS');
    }

    private function isCacheableRequest(Request $request): bool
    {
        return $request->isMethod('GET')
            && ! $request->headers->has('Authorization')
            && ! $request->cookies->has(config('session.cookie', 'laravel_session'));
    }

    /** The query that identifies the page, or null when the URL must not be cached. */
    private function cacheableQuery(Request $request): ?array
    {
        $query = $request->query();
        foreach (array_keys($query) as $name) {
            if (str_starts_with(strtolower((string) $name), 'utm_') || in_array(strtolower((string) $name), self::TRACKING_QUERY_KEYS, true)) {
                unset($query[$name]);
            }
        }
        if ($query === []) {
            return [];
        }
        if (count($query) > 2 || array_diff(array_keys($query), self::KEPT_QUERY_KEYS) !== []) {
            return null;
        }
        foreach ($query as $value) {
            if (! is_string($value) || strlen($value) > 12) {
                return null;
            }
        }
        ksort($query);

        return $query;
    }

    /** Seconds the response may be kept, or null when it must not be cached. */
    private function ttlFor(Response $response): ?int
    {
        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse
            || $response->getStatusCode() !== Response::HTTP_OK
            || $response->headers->has('Set-Cookie')) {
            return null;
        }

        if (! str_contains(strtolower((string) $response->headers->get('Content-Type')), 'text/html')) {
            return null;
        }

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        if (str_contains($cacheControl, 'no-store') || str_contains($cacheControl, 'private')
            || ! preg_match('/s-maxage=(\d+)/', $cacheControl, $match)) {
            return null;
        }

        $ttl = min((int) $match[1], (int) config('performance.html_cache_ttl'));

        return $ttl >= 1 ? $ttl : null;
    }

    private function storedHeaders(Response $response): array
    {
        return array_filter([
            'Content-Type' => $response->headers->get('Content-Type'),
            'ETag' => $response->headers->get('ETag'),
            'Vary' => $response->headers->get('Vary'),
        ], static fn ($value) => is_string($value) && $value !== '');
    }

    /** Browsers keep a page a few minutes; the edge (s-maxage) keeps it as long as the server still would. */
    private function setBrowserHeaders(Response $response, int $remaining): void
    {
        $browser = min($remaining, (int) config('performance.html_cache_browser_ttl'));
        $response->headers->set('Cache-Control', "public, max-age=$browser, s-maxage=$remaining");
    }

    private function tag(Response $response, string $state): Response
    {
        $response->headers->set('X-SalaTime-Html-Cache', $state);

        return $response;
    }
}
