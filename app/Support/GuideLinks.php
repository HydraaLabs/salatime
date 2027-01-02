<?php

namespace App\Support;

use App\Http\Controllers\Quran\Blog\BlogPublicController;
use App\Models\BlogPost;
use Illuminate\Support\Facades\Cache;

/** Links to the blog guides, shown on the home, prayer times and Hijri pages. */
class GuideLinks
{
    /** The newest guides in $locale. */
    public static function latest(string $locale, int $limit): array
    {
        return array_slice(self::all($locale), 0, $limit);
    }

    /**
     * $limit guides chosen from $seed: a page always shows the same ones, and
     * the pages together link to every guide.
     */
    public static function forPage(string $locale, string $seed, int $limit): array
    {
        $guides = self::all($locale);
        $count = count($guides);
        if ($count <= $limit) {
            return $guides;
        }
        $start = crc32($seed) % $count;

        return array_map(fn (int $i) => $guides[($start + $i) % $count], range(0, $limit - 1));
    }

    /** @return array<int, array{url: string, title: string, category: ?string}> */
    private static function all(string $locale): array
    {
        try {
            return Cache::remember("guide-links:v1:$locale", now()->addHour(), fn () => BlogPost::published()
                ->inLocale($locale)
                ->select(['id', 'slug', 'title', 'category', 'published_at'])
                ->with('translations:id,blog_post_id,locale,title')
                ->orderByDesc('published_at')
                ->get()
                ->map(fn (BlogPost $post) => $post->localize($locale))
                ->map(fn (BlogPost $post) => [
                    'url' => BlogPublicController::url($locale, $post->slug),
                    'title' => $post->title,
                    'category' => $post->category,
                ])->all());
        } catch (\Throwable) {
            // These links are an extra: the page must still open during database maintenance.
            return [];
        }
    }
}
