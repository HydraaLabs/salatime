# Cache HTML (Laravel + Cloudflare)

## Laravel (`CachePublicHtml`)

Rendered public pages are kept in the Laravel cache for at most 48 h (`HTML_CACHE_TTL`, seconds).
Each controller decides how long its page stays valid by sending `s-maxage`:

| Page | `s-maxage` |
|---|---|
| Home pages (`/`, `/ar`, `/bn`, `/hi`, `/es`, `/fr`), blog, privacy, terms, support, world prayer directory | 48 h |
| City prayer page (today's times in title, description and tables) | until the city's local midnight |
| Country prayer page (times of up to 8 cities) | until the earliest local midnight of those cities |
| Hijri calendar pages | until the next UTC midnight |

The "next prayer" block of a city page is computed in the browser from the exact prayer
instants shipped with the page, so a prayer boundary never needs a new render.

Bypassed: non-GET, session cookie, unknown query strings (only `lang` and `page` count;
`utm_*`, `gclid`, `fbclid`… are ignored), non-200, `Set-Cookie`, no `s-maxage`.
Header `X-SalaTime-Html-Cache: HIT|MISS|BYPASS`.

Admin saves (settings, content, blog posts) change the cache key, so edits show at once.
Manual flush: `php artisan tinker --execute="App\Support\ApplicationCache::invalidatePublicHtml();"`
Disable: `HTML_CACHE_ENABLED=false` in `.env`.

## Cloudflare cache rule

Cloudflare must follow the origin's `Cache-Control`, so a city page is never kept past local midnight.
Dashboard → salatime.net → Caching → Cache Rules → Create rule:

* Name: `HTML pages (respect origin TTL)`
* If: `Request Method equals GET` **and** `URI Path` matches one of
  `/`, `/ar`, `/bn`, `/hi`, `/es`, `/fr`, starts with `/en/prayer-times`, `/ar/prayer-times`,
  `/bn/prayer-times`, `/hi/prayer-times`, `/es/horarios-oracion`, `/fr/horaires-priere`,
  `/blog`, `/ar/blog`… (`/<lang>/blog`), `/privacy-policy`, `/terms-and-conditions`, `/support`,
  and the Hijri slugs (see `config/hijri_pages.php`).
  Simplest expression: `not starts_with(http.request.uri.path, "/api") and not starts_with(http.request.uri.path, "/admin") and not starts_with(http.request.uri.path, "/login") and not http.cookie contains "laravel_session"`
* Then: **Eligible for cache**; Edge TTL: **Use cache-control header if present, bypass cache if not**; Browser TTL: **Respect origin**.
* Cache key: leave default (full URL), or ignore query string for HTML.

Check: `curl -sI https://salatime.net/en/prayer-times/morocco/casablanca | grep -i cf-cache-status` → `MISS`, then `HIT`.
Purge (everything) after a deploy that changes HTML: Caching → Configuration → Purge Everything.
