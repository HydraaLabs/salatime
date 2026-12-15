<?php

namespace Tests\Feature;

use App\Http\Controllers\ContactController;
use App\Mail\Contact\ContactMessageMail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('contact:'.sha1('127.0.0.1'));
    }

    private function validPost(array $override = []): array
    {
        return array_merge([
            'name' => 'Amina',
            'email' => 'amina@example.com',
            'subject' => 'Fajr time',
            'message' => 'The Fajr time in my city looks early by 10 minutes.',
            'website' => '',
            'token' => ContactController::token(time() - 10),
        ], $override);
    }

    public function test_contact_page_exists_in_every_language_with_hreflang(): void
    {
        foreach (config('contact.slugs') as $locale => $slug) {
            $response = $this->get('/'.$slug)->assertOk()
                ->assertSee('<link rel="canonical" href="'.ContactController::url($locale).'">', false)
                ->assertSee('name="robots" content="index,follow"', false)
                ->assertSee('hreflang="x-default" href="'.ContactController::url('en').'"', false)
                ->assertSee(__('contact.heading', [], $locale))
                ->assertSee('contact@salatime.net')
                ->assertSee('data-contact-form', false);
            foreach (array_keys(config('contact.slugs')) as $alt) {
                $response->assertSee('href="'.ContactController::url($alt).'"', false);
            }
        }
    }

    public function test_sitemap_lists_every_contact_page(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();
        foreach (array_keys(config('contact.slugs')) as $locale) {
            $response->assertSee('<loc>'.ContactController::url($locale).'</loc>', false);
        }
    }

    public function test_valid_message_is_mailed_to_the_team_with_reply_to(): void
    {
        Mail::fake();

        $this->post('/fr/contact', $this->validPost())
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee(__('contact.sent', [], 'fr'));

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail) {
            return $mail->hasTo('contact@salatime.net')
                && $mail->hasReplyTo('amina@example.com')
                && $mail->contact['locale'] === 'fr'
                && str_contains($mail->render(), 'early by 10 minutes');
        });
    }

    public function test_honeypot_forged_and_too_fast_tokens_deliver_nothing(): void
    {
        Mail::fake();

        $this->post('/contact', $this->validPost(['website' => 'http://spam.example']))->assertOk();
        $this->post('/contact', $this->validPost(['token' => '']))->assertOk();
        $this->post('/contact', $this->validPost(['token' => time().'.'.str_repeat('a', 64)]))->assertOk();
        $this->post('/contact', $this->validPost(['token' => ContactController::token(time())]))->assertOk();
        $this->post('/contact', $this->validPost(['token' => ContactController::token(time() - 30 * 86400)]))->assertOk();

        Mail::assertNothingSent();
    }

    public function test_invalid_fields_and_link_spam_are_refused(): void
    {
        Mail::fake();

        $this->post('/contact', $this->validPost(['email' => 'not-an-email', 'message' => 'short']))
            ->assertStatus(422)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="Amina"', false);

        $this->post('/contact', $this->validPost(['message' => 'Buy http://a.example http://b.example http://c.example now']))
            ->assertStatus(422);

        Mail::assertNothingSent();
    }

    public function test_visitors_are_limited_per_hour(): void
    {
        Mail::fake();

        for ($i = 0; $i < config('contact.per_hour'); $i++) {
            $this->post('/contact', $this->validPost())->assertOk();
        }
        $this->post('/contact', $this->validPost())->assertStatus(429);

        Mail::assertSent(ContactMessageMail::class, config('contact.per_hour'));
    }

    public function test_footers_link_to_the_contact_page(): void
    {
        $this->get('/privacy-policy')->assertSee('href="'.url('contact').'"', false);
        $this->get('/fr/horaires-priere')->assertSee('href="'.ContactController::url('fr').'"', false);
    }

    private function enableTurnstile(): void
    {
        config(['contact.turnstile' => ['site_key' => '1x00000000000000000000AA', 'secret' => 'test-secret', 'hostnames' => ['salatime.net']]]);
    }

    public function test_turnstile_is_off_without_keys(): void
    {
        $this->get('/contact')->assertDontSee('challenges.cloudflare.com', false)->assertDontSee('class="cf-turnstile"', false);
    }

    public function test_turnstile_widget_is_shown_when_configured(): void
    {
        $this->enableTurnstile();
        $this->get('/fr/contact')
            ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false)
            ->assertSee('data-sitekey="1x00000000000000000000AA" data-action="contact"', false);
    }

    public function test_turnstile_pass_sends_the_message(): void
    {
        $this->enableTurnstile();
        Mail::fake();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'contact', 'hostname' => 'salatime.net'])]);

        $this->post('/contact', $this->validPost(['cf-turnstile-response' => 'tok']))->assertOk();

        Mail::assertSent(ContactMessageMail::class, 1);
        Http::assertSent(fn ($request) => $request['secret'] === 'test-secret' && $request['response'] === 'tok');
    }

    public function test_turnstile_failures_block_the_message(): void
    {
        $this->enableTurnstile();
        Mail::fake();

        $this->post('/contact', $this->validPost())->assertStatus(403)->assertSee(__('contact.captcha'));

        foreach ([
            ['success' => false, 'error-codes' => ['invalid-input-response']],
            ['success' => true, 'action' => 'login', 'hostname' => 'salatime.net'],
            ['success' => true, 'action' => 'contact', 'hostname' => 'evil.example'],
        ] as $answer) {
            Http::fake(['challenges.cloudflare.com/*' => Http::response($answer)]);
            $this->post('/contact', $this->validPost(['cf-turnstile-response' => 'tok']))->assertStatus(403);
        }

        Http::fake(['challenges.cloudflare.com/*' => Http::response('down', 500)]);
        $this->post('/contact', $this->validPost(['cf-turnstile-response' => 'tok']))->assertStatus(403);

        Mail::assertNothingSent();
    }

    public function test_a_dropped_smtp_connection_is_retried(): void
    {
        config(['contact.mail_retry_ms' => 0]);
        $calls = 0;
        $mailer = \Mockery::mock(\Illuminate\Mail\Mailer::class);
        $mailer->shouldReceive('to')->andReturnSelf();
        $mailer->shouldReceive('send')->andReturnUsing(function () use (&$calls) {
            if (++$calls < 3) {
                throw new \Symfony\Component\Mailer\Exception\TransportException('Connection to "smtp.example:587" has been closed unexpectedly.');
            }

            return null;
        });
        Mail::shouldReceive('mailer')->andReturn($mailer);
        Mail::shouldReceive('purge');

        $this->post('/contact', $this->validPost())->assertOk()->assertSee(__('contact.sent'));
        $this->assertSame(3, $calls);
    }

    public function test_the_visitor_is_told_when_every_attempt_fails(): void
    {
        config(['contact.mail_retry_ms' => 0]);
        $mailer = \Mockery::mock(\Illuminate\Mail\Mailer::class);
        $mailer->shouldReceive('to')->andReturnSelf();
        $mailer->shouldReceive('send')->times(3)->andThrow(new \Symfony\Component\Mailer\Exception\TransportException('closed'));
        Mail::shouldReceive('mailer')->andReturn($mailer);
        Mail::shouldReceive('purge');

        $this->post('/contact', $this->validPost())->assertStatus(503)->assertSee('contact@salatime.net');
    }
}
