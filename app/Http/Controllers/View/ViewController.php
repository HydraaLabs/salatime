<?php

namespace App\Http\Controllers\View;

use App\Http\Controllers\Controller;
use App\Http\Controllers\HijriPageController;
use App\Models\Quran\Chapter\Chapter;
use App\Models\Quran\Reciter\Reciter;
use App\Services\Hijri\HijriCalendar;
use App\Services\Prayer\PrayerPageCatalog;
use App\Services\Setting\SettingService;
use App\Support\GuideLinks;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

class ViewController extends Controller
{
    public function userList(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        return view('user.index');
    }

    public function roleList(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        return view('role.index');
    }

    public function importQuran(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application|\Illuminate\Http\RedirectResponse
    {
        $chapterCount = Chapter::query()->count();
        if ($chapterCount == 114) {
            return redirect()->route('dashboard')->with('error', 'Sorry you are already imported Quran in your system.');
        }

        return view('quran_import.index');
    }

    public function sifatList(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        return view('sifat.index');
    }

    public function dhikrList(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        return view('dhikr.index');
    }

    public function duaList(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        return view('dua.index');
    }

    public function wallpaperList(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        return view('wallpaper.index');
    }

    public function wallpaperCategory(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        return view('wallpaper.category.index');
    }

    public function prayerTimeList(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        return view('prayer_times.index');
    }

    public function prayerTimeCreate(): View|Application|Factory|\Illuminate\Contracts\Foundation\Application
    {
        return view('prayer_times.create');
    }

    public function prayerTimeEdit($id): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('prayer_times.edit', compact('id'));
    }

    public function myProfile(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        $user = auth()->user()->load('profile');

        return view('profile.index', compact('user'));
    }

    public function setting(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('setting.index');
    }

    public function categoryList(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('category.index');
    }

    public function donationList(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('donation.index');
    }

    public function paymentMethodList()
    {
        return view('payment.index');
    }

    public function prayerTimeImport(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('prayer_times.import');
    }

    public function audioReciterList(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('reciter.index');
    }

    public function audioSuraList(Reciter $reciter): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('reciter-audio.index', compact('reciter'));
    }

    public function bulkSuraImport(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('reciter-audio.bulk-import');
    }

    public function landingHero(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('landing_admin.hero');
    }

    public function landingStats(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('landing_admin.stats');
    }

    public function landingFeatures(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('landing_admin.features');
    }

    public function landingSections(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('landing_admin.sections');
    }

    public function landingDownload(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('landing_admin.download');
    }

    public function landingFooter(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('landing_admin.footer');
    }

    public function landingSeo(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('landing_admin.seo');
    }

    public function blogList(): Factory|Application|View|\Illuminate\Contracts\Foundation\Application
    {
        return view('blog_admin.index');
    }

    public function landingPage(Request $request, ?string $landingLocale = null)
    {
        try {
            $landing = resolve(SettingService::class)->getCachedFormattedSettings('landing');
            $app = resolve(SettingService::class)->getCachedFormattedSettings('app');
        } catch (\Throwable $e) {
            $landing = [];
            $app = [];
        }

        $defaults = [
            'app_name' => 'SalaTime',
            'hero_badge_text' => 'Free on Android & iOS',
            'hero_title' => 'Your Complete',
            'hero_subtitle' => 'Islamic Companion',
            'hero_description' => 'SalaTime brings you accurate daily prayer times, the full Quran, hadith, dua, Qibla compass, nearby mosques, Zakat calculator, and 10 languages — free on Android and iOS.',
            'rating' => '4.9',
            'downloads_count' => '100K+',
            'languages_count' => '40+',
            'app_store_url' => $app['app_store_url'] ?? config('seo.app_store_url'),
            'play_store_url' => $app['play_store_url'] ?? config('seo.play_store_url'),
            'web_logo' => $app['web_logo'] ?? null,
            'codecanyon_url' => 'https://codecanyon.net/item/zabi-islamic-flutter-android-iso-app/50458856',
            'features_title' => 'Everything You Need',
            'features_description' => 'A complete Islamic lifestyle companion packed with features that help you stay connected to your faith every day.',
            'quran_title' => 'Full Quran Reading',
            'quran_title_highlight' => 'Experience',
            'quran_description' => 'Read, listen, and understand the Holy Quran with multi-language translations, phonetic transliteration, and beautiful Arabic typography. Share your favorite ayahs with one tap.',
            'quran_offline_note' => 'Full offline experience with background play, bookmarks & 100+ reciters in the SalaTime app.',
            'prayer_title' => 'Never Miss',
            'prayer_title_highlight' => 'A Prayer',
            'prayer_description' => 'Get accurate prayer times for your location with beautiful Adhan notifications. Find the Qibla direction with an improved compass, and stay on top of Ramadan Sehri & Iftar schedules.',
            'ai_title' => 'Powered by Artificial Intelligence',
            'ai_description' => 'Get intelligent Islamic guidance at your fingertips — anytime, anywhere.',
            'ai_chat_card_title' => 'AI Islamic Chat',
            'ai_chat_card_description' => 'Ask any Islamic question and receive knowledgeable, accurate answers instantly. From fiqh rulings to daily duas, our AI assistant is always ready to guide you.',
            'ai_name_card_title' => 'Islamic Name Generator',
            'ai_name_card_description' => 'Find the perfect Islamic name for your child. Our AI generates beautiful, meaningful names with their Arabic origin, meaning, and pronunciation.',
            'dhikr_title' => 'Dhikr, Dua & Remembrance',
            'dhikr_description' => 'Stay connected to Allah with our comprehensive collection of duas and dhikr for every occasion.',
            'donation_verse_arabic' => 'مَّثَلُ الَّذِينَ يُنفِقُونَ أَمْوَالَهُمْ فِي سَبِيلِ اللَّهِ كَمَثَلِ حَبَّةٍ أَنبَتَتْ سَبْعَ سَنَابِلَ',
            'donation_verse_translation' => '"The example of those who spend in the way of Allah is like a grain that sprouts seven ears" — Al-Baqarah 2:261',
            'donation_accepted_label' => 'Accepted via',
            'donation_gateways' => "Razorpay\nPaystack\nStripe\nPayPal\nSslCommerz",
            'ai_chat_badge' => 'Live Demo • Powered by Groq',
            'ai_chat_title_line1' => 'Ask Any',
            'ai_chat_title_line2' => 'Islamic Question',
            'ai_chat_description' => 'Get instant, knowledgeable answers about Islam — from Quran & Hadith to prayer, fiqh, and daily Muslim life. Lightning-fast AI, right here on the page.',
            'ai_chat_try_label' => 'Try asking:',
            'name_gen_title' => 'Islamic Name',
            'name_gen_title_highlight' => 'Generator',
            'name_gen_description' => 'Discover beautiful, meaningful Islamic names with Arabic script, English transliteration, and origins — powered by AI.',
            'tech_title' => 'Built for Performance',
            'tech_subtitle' => 'Modern, fast, and cross-platform',
            'download_title' => 'Start Your Islamic',
            'download_title_highlight' => 'Journey Today',
            'download_description' => 'Join hundreds of thousands of Muslims worldwide who use SalaTime for their daily Islamic needs. Download for free today.',
            'codecanyon_prompt_text' => 'Want to resell or customize?',
            'codecanyon_link_text' => 'Get the source code on CodeCanyon →',
            'show_codecanyon_link' => '0',
            'footer_description' => 'Your complete Islamic companion app. Bringing the beauty of Islam to your fingertips with modern technology.',
            'features' => [],
            // SEO defaults
            'seo_title' => config('seo.title'),
            'seo_description' => config('seo.description'),
            'seo_keywords' => null,
            'seo_canonical_url' => config('seo.site_url').'/',
            'seo_robots' => 'index,follow',
            'seo_og_title' => config('seo.title'),
            'seo_og_description' => config('seo.description'),
            'seo_og_image' => config('seo.social_image'),
            'seo_twitter_card' => 'summary_large_image',
            'seo_twitter_title' => config('seo.title'),
            'seo_twitter_description' => config('seo.description'),
            'seo_google_analytics' => null,
            'seo_google_verification' => null,
        ];

        // Merge only non-empty saved values on top of defaults
        $saved = array_filter((array) $landing, fn ($v) => $v !== null && $v !== '');
        $s = array_merge($defaults, $saved);

        // Retire SEO values shipped by the former template while preserving
        // genuinely customized admin values.
        $legacySeoValues = [
            'seo_title' => 'SalaTime — Complete Islamic Companion App | Quran, Prayer & Qibla',
            'seo_description' => 'SalaTime is your complete Islamic companion app. Read Quran, get accurate prayer times, AI Islamic guidance, Qibla finder, Zakat calculator, and more. Free on iOS & Android.',
            'seo_og_title' => 'SalaTime — Complete Islamic Companion App',
            'seo_og_description' => 'Read Quran, get prayer times, Qibla finder, and Zakat calculator. Download SalaTime free on iOS & Android.',
            'seo_twitter_title' => 'SalaTime — Complete Islamic Companion App',
            'seo_twitter_description' => 'Read Quran, get prayer times, Qibla finder, and more. Download SalaTime free on iOS & Android.',
        ];

        foreach ($legacySeoValues as $key => $legacyValue) {
            if (($s[$key] ?? null) === $legacyValue) {
                $s[$key] = str_contains($key, 'title') ? config('seo.title') : config('seo.description');
            }
        }

        // The landing page has one canonical URL. Never allow the historical
        // template domain or a second host to be emitted from saved settings.
        $landingLocales = config('landing_locales.locales');
        $requestedLang = $request->query('lang');
        if ($landingLocale === null && is_string($requestedLang) && isset($landingLocales[$requestedLang]) && count($request->query()) === 1) {
            // "/?lang=fr" is the same page as "/fr": send visitors and crawlers there.
            return redirect($landingLocales[$requestedLang]['path'], 301);
        }
        $landingLocale ??= 'en';
        app()->setLocale($landingLocale);
        $landingSeo = $landingLocales[$landingLocale];
        $siteUrl = config('seo.site_url');
        $landingUrl = $siteUrl.($landingSeo['path'] === '/' ? '/' : $landingSeo['path']);
        $landingAlternates = collect($landingLocales)->mapWithKeys(fn ($l) => [
            $l['language_tag'] => $siteUrl.($l['path'] === '/' ? '/' : $l['path']),
        ])->all();

        // The AI chat and name generator are disabled in the app: never advertise
        // them, even when saved landing settings still mention them.
        $mentionsAi = fn (string $text) => (bool) preg_match('/\b(AI|IA)\b|artificial intelligence|intelligence artificielle/i', $text);

        // Saved admin SEO text wins for English, unless it is too long for a search result or sells the AI features.
        $tooLong = fn (?string $text, int $limit) => $text !== null && (mb_strlen($text) > $limit || $mentionsAi($text));
        if ($landingLocale === 'en' && ! $tooLong($s['seo_title'] ?? null, config('landing_locales.title_limit'))
            && ! empty($s['seo_title'])) {
            $landingSeo['title'] = $s['seo_title'];
        }
        if ($landingLocale === 'en' && ! $tooLong($s['seo_description'] ?? null, config('landing_locales.description_limit'))
            && ! empty($s['seo_description'])) {
            $landingSeo['description'] = $s['seo_description'];
        }
        foreach (['seo_title' => 'title', 'seo_og_title' => 'title', 'seo_twitter_title' => 'title',
            'seo_description' => 'description', 'seo_og_description' => 'description', 'seo_twitter_description' => 'description'] as $setting => $field) {
            if ($landingLocale !== 'en' || $tooLong($s[$setting] ?? null, $field === 'title' ? config('landing_locales.title_limit') : config('landing_locales.description_limit'))) {
                $s[$setting] = $landingSeo[$field];
            }
        }
        $s['seo_canonical_url'] = $landingUrl;
        if (empty($s['seo_og_image']) || $s['seo_og_image'] === 'assets/img/logo.png') {
            $s['seo_og_image'] = config('seo.social_image');
        }

        // Features JSON is stored separately
        $s['features'] = [];
        if (! empty($landing['features_json'])) {
            try {
                $parsed = json_decode($landing['features_json'], true);
                if (is_array($parsed) && count($parsed)) {
                    $s['features'] = $parsed;
                }
            } catch (\Throwable $e) {
                // fall through to empty array
            }
        }

        $s['features'] = array_values(array_filter($s['features'],
            fn ($feature) => ! $mentionsAi(($feature['title'] ?? '').' '.($feature['description'] ?? '').' '.($feature['bullets'] ?? ''))));
        if (! empty($s['seo_keywords'])) {
            $s['seo_keywords'] = implode(', ', array_filter(array_map('trim', explode(',', $s['seo_keywords'])),
                fn ($keyword) => $keyword !== '' && ! $mentionsAi($keyword)));
        }

        // Repeatable card lists stored as JSON, each with a hardcoded fallback
        $decodeList = function (?string $json, array $fallback) {
            if (! empty($json)) {
                try {
                    $parsed = json_decode($json, true);
                    if (is_array($parsed) && count($parsed)) {
                        return $parsed;
                    }
                } catch (\Throwable $e) {
                    // fall through to fallback
                }
            }

            return $fallback;
        };

        $s['donation_why'] = $decodeList($landing['donation_why_json'] ?? null, [
            ['icon' => '📱', 'title' => 'Free App Forever', 'description' => 'Keeps the app free for millions of Muslims globally.'],
            ['icon' => '🌍', 'title' => 'Global Infrastructure', 'description' => 'Funds servers, CDN, and 24/7 uptime for all users.'],
            ['icon' => '✨', 'title' => 'New Features', 'description' => 'Enables development of new Islamic tools and content.'],
            ['icon' => '🛡️', 'title' => 'Privacy & Security', 'description' => 'Maintains privacy-first infrastructure with no ads.'],
        ]);

        $s['ai_chat_features'] = $decodeList($landing['ai_chat_features_json'] ?? null, [
            ['icon' => '⚡', 'title' => 'Sub-second Responses', 'description' => 'Groq LPU technology delivers answers in milliseconds'],
            ['icon' => '📚', 'title' => 'Quran & Hadith Referenced', 'description' => 'Answers include Arabic text and authentic source citations'],
            ['icon' => '📱', 'title' => 'Full Experience in the App', 'description' => 'Chat history, offline access, and more inside SalaTime'],
        ]);

        $s['ai_chat_suggestions'] = $decodeList($landing['ai_chat_suggestions_json'] ?? null, [
            ['label' => 'Dua before sleeping', 'question' => 'What is the dua before sleeping?'],
            ['label' => 'Pillars of Islam', 'question' => 'What are the pillars of Islam?'],
            ['label' => 'How to do Wudu', 'question' => 'How to perform Wudu correctly?'],
            ['label' => 'Ramadan fasting rules', 'question' => 'What is the ruling on fasting in Ramadan?'],
            ['label' => 'Zakat explained', 'question' => 'What is Zakat and how is it calculated?'],
        ]);

        $s['tech_specs'] = $decodeList($landing['tech_specs_json'] ?? null, [
            ['icon' => '⚡', 'title' => 'Flutter Framework', 'description' => 'Built with Flutter & Dart 3.1.5 for smooth 60fps performance'],
            ['icon' => '📱', 'title' => 'Cross-Platform', 'description' => 'One codebase, native performance on both iOS and Android'],
            ['icon' => '🔄', 'title' => 'Free Updates', 'description' => 'Regular feature updates and bug fixes at no extra cost'],
            ['icon' => '🛡️', 'title' => 'Privacy First', 'description' => 'Your data stays private with minimal permissions required'],
        ]);

        $showAdminLogin = env('SHOW_ADMIN_LOGIN', true);
        $showBuy = env('SHOW_BUY', false);

        $catalog = app(PrayerPageCatalog::class);
        $locales = array_keys(config('prayer_pages.locales'));
        $featuredCityPairs = [
            ['SA', 'makkah-104515'],
            ['GB', 'london-2643743'],
            ['FR', 'paris-2988507'],
            ['MA', 'casablanca'],
            ['EG', 'cairo-360630'],
            ['TR', 'istanbul-745044'],
            ['PK', 'karachi-1174872'],
            ['BD', 'dhaka-1185241'],
            ['ID', 'jakarta-1642911'],
            ['MY', 'kuala-lumpur-1735161'],
            ['AE', 'dubai-292223'],
            ['US', 'new-york-city-5128581'],
        ];
        $popularCities = [];
        $countries = $catalog->countries();
        foreach ($featuredCityPairs as [$code, $slug]) {
            if (! isset($countries[$code]['cities'][$slug])) {
                continue;
            }
            $city = $countries[$code]['cities'][$slug];
            $urls = [];
            foreach ($locales as $locale) {
                $urls[$locale] = $catalog->url($locale, $code, $slug);
            }
            $popularCities[] = [
                'code' => $code,
                'slug' => $slug,
                'names' => $city['names'],
                'urls' => $urls,
            ];
        }

        // Page text: English comes from the view and the admin settings, other languages from lang/*/landing.php.
        $translations = $landingLocale === 'en' ? [] : (array) __('landing', [], $landingLocale);
        $tr = fn (string $key, $default) => Arr::get($translations, $key) ?? $default;

        $guides = GuideLinks::latest($landingLocale, 6);
        $hijri = app(HijriCalendar::class)->fromGregorian(CarbonImmutable::now('UTC'));
        $hijriLinks = [
            ['url' => HijriPageController::url($landingLocale, $hijri['year'], $hijri['month']),
                'label' => __('hijri_pages.month_heading', ['month' => __('hijri_pages.months.'.$hijri['month']), 'year' => $hijri['year']])],
            ['url' => HijriPageController::url($landingLocale, $hijri['year']), 'label' => __('hijri_pages.year_heading', ['year' => $hijri['year']])],
            ['url' => HijriPageController::url($landingLocale, now()->year), 'label' => __('hijri_pages.gregorian_heading', ['year' => now()->year])],
        ];

        // Static page: the HTML cache may keep it for 48 hours (see CachePublicHtml).
        $ttl = (int) config('performance.html_cache_ttl');

        return response()
            ->view('landing.index', compact('s', 'showAdminLogin', 'showBuy', 'popularCities', 'landingLocale', 'landingSeo', 'landingAlternates', 'tr', 'guides', 'hijriLinks'))
            ->header('Cache-Control', "public, max-age=600, s-maxage=$ttl")
            ->header('Vary', 'Accept-Encoding');
    }
}
