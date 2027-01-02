<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocalizedLandingTest extends TestCase
{
    public function test_every_language_has_its_own_indexable_home_page(): void
    {
        foreach (config('landing_locales.locales') as $locale => $settings) {
            $url = $locale === 'en' ? '/' : '/'.$locale;
            $canonical = 'https://salatime.net'.($locale === 'en' ? '/' : '/'.$locale);
            $response = $this->get($url)->assertOk();
            $response->assertSee('<html lang="'.$settings['language_tag'].'" dir="'.$settings['dir'].'">', false)
                ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
                ->assertSee('<meta name="robots" content="index,follow,max-image-preview:large">', false)
                ->assertSee('<meta property="og:locale" content="'.$settings['og_locale'].'">', false)
                ->assertSee('<title>'.e($settings['title']).'</title>', false)
                ->assertSee('hreflang="x-default" href="https://salatime.net/"', false)
                ->assertDontSee('cdn.tailwindcss.com');
            foreach (config('landing_locales.locales') as $other) {
                $href = 'https://salatime.net'.$other['path'];
                $response->assertSee('<link rel="alternate" hreflang="'.$other['language_tag'].'" href="'.$href.'">', false);
            }
            $response->assertSee('<style id="landing-tailwind">', false);
        }
    }

    public function test_each_home_page_is_translated_in_the_html_itself(): void
    {
        foreach (array_diff(array_keys(config('landing_locales.locales')), ['en']) as $locale) {
            $text = require lang_path("$locale/landing.php");
            $html = $this->get('/'.$locale)->assertOk()
                ->assertSee($text['hero']['title'])
                ->assertSee($text['hero']['description'])
                ->assertSee($text['feature'][0]['bullets'][0])
                ->assertSee($text['tech']['flutter_desc'])
                ->assertSee($text['footer']['copyright'])
                ->getContent();
            foreach (['Your Complete', 'Everything You Need', 'Never Miss', 'Qibla Finder', 'Skip to content', 'All rights reserved'] as $english) {
                $this->assertStringNotContainsString($english, $html, $locale);
            }
            // Links stay in the language of the page and avoid the "?lang=" redirect.
            $this->assertStringNotContainsString('?lang=', $html);
            $this->assertStringContainsString('href="'.\App\Http\Controllers\HijriPageController::url($locale).'"', $html);
            $this->assertStringContainsString('href="'.\App\Http\Controllers\Quran\Blog\BlogPublicController::url($locale).'"', $html);
        }
    }

    public function test_every_language_translates_the_same_home_page_texts(): void
    {
        $expected = array_keys(\Illuminate\Support\Arr::dot(require lang_path('fr/landing.php')));
        foreach (['ar', 'bn', 'hi', 'es'] as $locale) {
            $texts = \Illuminate\Support\Arr::dot(require lang_path("$locale/landing.php"));
            $this->assertEqualsCanonicalizing($expected, array_keys($texts), $locale);
            $this->assertNotContains('', $texts, $locale);
        }
    }

    public function test_saved_seo_text_never_advertises_the_removed_ai_features(): void
    {
        $this->mock(\App\Services\Setting\SettingService::class, fn ($mock) => $mock->shouldReceive('getCachedFormattedSettings')->andReturnUsing(
            fn ($context) => $context === 'landing' ? [
                'seo_title' => 'SalaTime — Complete Islamic Companion App | Quran, Prayer & AI',
                'seo_og_description' => 'Read Quran, get prayer times, AI Islamic guidance.',
            ] : []
        ));
        $this->get('/')->assertOk()
            ->assertSee('<title>'.e(config('landing_locales.locales.en.title')).'</title>', false)
            ->assertDontSee('AI Islamic guidance');
    }

    public function test_the_sitemap_lists_every_home_page(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();
        foreach (config('landing_locales.locales') as $settings) {
            $response->assertSee('<loc>https://salatime.net'.$settings['path'].'</loc>', false);
        }
    }

    public function test_titles_and_descriptions_fit_a_search_result(): void
    {
        foreach (config('landing_locales.locales') as $locale => $settings) {
            $this->assertLessThanOrEqual(config('landing_locales.title_limit'), mb_strlen($settings['title']), $locale);
            $this->assertLessThanOrEqual(config('landing_locales.description_limit'), mb_strlen($settings['description']), $locale);
        }
    }

    public function test_en_and_the_lang_parameter_redirect_to_the_localized_home_page(): void
    {
        $this->get('/en')->assertStatus(301)->assertRedirect('/');
        $this->get('/?lang=fr')->assertStatus(301)->assertRedirect('/fr');
        $this->get('/?lang=xx')->assertOk();
    }

    public function test_the_landing_page_is_kept_48_hours_at_the_edge(): void
    {
        $response = $this->get('/fr')->assertOk();
        $this->assertSame(172800, (int) $response->headers->getCacheControlDirective('s-maxage'));
        $this->assertSame(600, (int) $response->headers->getCacheControlDirective('max-age'));
    }

    public function test_the_small_pages_describe_themselves_with_json_ld(): void
    {
        foreach (['/privacy-policy' => 'WebPage', '/terms-and-conditions' => 'WebPage', '/support' => 'ContactPage', '/blog' => 'CollectionPage'] as $url => $type) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~<script type="application/ld\+json">(.+?)</script>~s', $html, $url);
            preg_match_all('~<script type="application/ld\+json">(.+?)</script>~s', $html, $blocks);
            $types = collect($blocks[1])->flatMap(fn ($json) => collect(json_decode($json, true)['@graph'] ?? [])->pluck('@type'))->all();
            $this->assertContains($type, $types, $url);
            $this->assertContains('BreadcrumbList', $types, $url);
        }
    }
}
