<?php

namespace App\Services\Prayer;

/**
 * Decides which prayer pages search engines may index.
 *
 * The November 2026 core update demoted the whole site, which served about 9,850
 * near-identical city pages. Every page stays reachable for visitors, but only
 * the pages listed in resources/data/prayer-indexing.json (built by
 * scripts/build_prayer_indexing.py) are indexable, listed in the sitemap and
 * linked through hreflang. The others are served with noindex,follow.
 */
class PrayerIndexPolicy
{
    public const INDEX = 'index,follow,max-image-preview:large';

    public const NOINDEX = 'noindex,follow';

    private ?array $data = null;

    private ?array $cities = null;

    public function __construct(private readonly PrayerPageCatalog $catalog)
    {
    }

    /** Locales in which pages about this country may be indexed (world index: all). */
    public function locales(?string $code = null): array
    {
        $all = array_keys(config('prayer_pages.locales'));
        if ($code === null) {
            return $all;
        }
        $locales = $this->data()['country_locales'][$code] ?? ['en'];

        return array_values(array_intersect($all, $locales));
    }

    public function isIndexable(string $locale, ?string $code = null, ?string $city = null): bool
    {
        if (! in_array($locale, $this->locales($code), true)) {
            return false;
        }
        if ($city === null) {
            return true;
        }
        if ($code === 'MA' && ($this->data()['morocco_all_cities'] ?? false)) {
            return true;
        }

        return isset($this->cities()[$code.'/'.$city]);
    }

    public function robots(string $locale, ?string $code = null, ?string $city = null): string
    {
        return $this->isIndexable($locale, $code, $city) ? self::INDEX : self::NOINDEX;
    }

    /**
     * hreflang links (language tag => URL) between the indexable versions of a
     * page. A noindex page gets none: Google ignores hreflang there.
     */
    public function hreflang(string $locale, ?string $code = null, ?string $city = null): array
    {
        if (! $this->isIndexable($locale, $code, $city)) {
            return [];
        }

        return collect($this->locales($code))->mapWithKeys(fn ($l) => [
            config("prayer_pages.locales.$l.language_tag") => $this->catalog->url($l, $code, $city),
        ])->all();
    }

    private function data(): array
    {
        return $this->data ??= json_decode(
            file_get_contents(resource_path('data/prayer-indexing.json')), true, 512, JSON_THROW_ON_ERROR
        );
    }

    private function cities(): array
    {
        return $this->cities ??= array_fill_keys($this->data()['cities'], true);
    }
}
