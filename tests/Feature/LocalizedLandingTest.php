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
            $response->assertSee('assets/css/landing-tailwind.css', false);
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
