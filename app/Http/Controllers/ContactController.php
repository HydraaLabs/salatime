<?php

namespace App\Http\Controllers;

use App\Mail\Contact\ContactMessageMail;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

/**
 * Public contact page in every site language.
 *
 * The public pages run without session or CSRF (they are cached), so the form is protected
 * without them: a hidden honeypot field, a signed timestamp that the page's script copies
 * into the form after a few seconds (bots that post without running the page fail), a
 * per-IP hourly limit, a cap on links in the message and, when its keys are set,
 * Cloudflare Turnstile checked server-side (siteverify) before the message is mailed.
 */
class ContactController extends Controller
{
    public function show(string $locale = 'en'): Response
    {
        return $this->page($locale)
            ->header('Cache-Control', 'public, max-age=3600, s-maxage=3600')
            ->header('Vary', 'Accept-Encoding');
    }

    public function send(Request $request, string $locale = 'en'): Response
    {
        $email = config('contact.recipient');

        // Honeypot or missing/forged/too fast token: answer as if sent, deliver nothing.
        if (filled($request->input('website')) || ! $this->validToken((string) $request->input('token'))) {
            return $this->page($locale, ['status' => 'sent'])->header('Cache-Control', 'no-store');
        }

        $limiterKey = 'contact:'.sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($limiterKey, (int) config('contact.per_hour'))) {
            return $this->page($locale, ['status' => 'throttled', 'old' => $request->only('name', 'email', 'subject', 'message')], 429)
                ->header('Cache-Control', 'no-store');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $validator->after(function ($validator) use ($request) {
            $links = preg_match_all('~https?://|www\.~i', (string) $request->input('message'));
            if ($links > (int) config('contact.max_links')) {
                $validator->errors()->add('message', 'links');
            }
        });

        if ($validator->fails()) {
            return $this->page($locale, [
                'status' => 'invalid',
                'invalid' => array_keys($validator->errors()->messages()),
                'old' => $request->only('name', 'email', 'subject', 'message'),
            ], 422)->header('Cache-Control', 'no-store');
        }

        if (self::turnstileEnabled() && ! $this->turnstilePassed($request)) {
            return $this->page($locale, ['status' => 'captcha', 'old' => $request->only('name', 'email', 'subject', 'message')], 403)
                ->header('Cache-Control', 'no-store');
        }

        RateLimiter::hit($limiterKey, 3600);

        $contact = [
            'name' => $this->oneLine($request->input('name')),
            'email' => trim((string) $request->input('email')),
            'subject' => $this->oneLine($request->input('subject')),
            'message' => trim((string) $request->input('message')),
            'locale' => $locale,
            'page' => self::url($locale),
        ];

        try {
            $this->deliver($email, $contact);
        } catch (\Throwable $exception) {
            // Keep the message in the log so that it is not lost when mail delivery fails.
            Log::error('Contact form message could not be mailed: '.$exception->getMessage(), ['contact' => $contact]);

            return $this->page($locale, ['status' => 'failed', 'old' => $request->only('name', 'email', 'subject', 'message')], 503)
                ->header('Cache-Control', 'no-store');
        }

        return $this->page($locale, ['status' => 'sent'])->header('Cache-Control', 'no-store');
    }

    /**
     * Mails the message, retrying when the SMTP server drops the connection: the shared hosting's
     * outgoing IP is cut off now and then by the mail provider (a retry a moment later goes through).
     */
    private function deliver(string $email, array $contact): void
    {
        $attempts = max(1, (int) config('contact.mail_attempts', 3));
        for ($attempt = 1; ; $attempt++) {
            try {
                Mail::mailer($this->mailer())->to($email)->send(new ContactMessageMail($contact));

                return;
            } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception) {
                if ($attempt >= $attempts) {
                    throw $exception;
                }
                Log::warning("Contact form mail attempt $attempt failed, retrying: ".$exception->getMessage());
                // Drop the cached mailer so that the next attempt opens a fresh SMTP connection.
                Mail::purge($this->mailer());
                usleep((int) config('contact.mail_retry_ms', 1500) * 1000);
            }
        }
    }

    public static function url(string $locale = 'en'): string
    {
        $slug = config("contact.slugs.$locale") ?? config('contact.slugs.en');

        return rtrim(config('seo.site_url'), '/').'/'.$slug;
    }

    public static function turnstileEnabled(): bool
    {
        return filled(config('contact.turnstile.site_key')) && filled(config('contact.turnstile.secret'));
    }

    /** Siteverify: success, action "contact" and an allowed hostname. Fails closed on any error. */
    private function turnstilePassed(Request $request): bool
    {
        $token = $request->input('cf-turnstile-response');
        $hostnames = config('contact.turnstile.hostnames', []);
        if (! is_string($token) || $token === '' || strlen($token) > 2048 || $hostnames === []) {
            return false;
        }

        try {
            $result = Http::asForm()->timeout(10)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('contact.turnstile.secret'),
                'response' => $token,
                'remoteip' => $request->ip(),
            ]);
            if (! $result->successful()) {
                Log::warning('Turnstile siteverify HTTP '.$result->status());

                return false;
            }
            $data = $result->json();
        } catch (\Throwable $exception) {
            Log::warning('Turnstile siteverify failed: '.$exception->getMessage());

            return false;
        }

        return is_array($data)
            && ($data['success'] ?? false) === true
            && ($data['action'] ?? null) === 'contact'
            && in_array($data['hostname'] ?? null, $hostnames, true);
    }

    /** Signed form timestamp, "time.signature". */
    public static function token(?int $time = null): string
    {
        $time ??= time();

        return $time.'.'.hash_hmac('sha256', 'contact-form|'.$time, (string) config('app.key'));
    }

    private function validToken(string $token): bool
    {
        if (! preg_match('/^(\d{9,12})\.([a-f0-9]{64})$/', $token, $m)) {
            return false;
        }
        $age = time() - (int) $m[1];

        return hash_equals(self::token((int) $m[1]), $token)
            && $age >= (int) config('contact.min_seconds')
            && $age <= (int) config('contact.max_seconds');
    }

    /** The account mail transport when it is configured (it delivers the app's account e-mails), otherwise the default one. */
    private function mailer(): ?string
    {
        $transport = config('mail.mailers.mobile_accounts', []);
        foreach (['host', 'username', 'password'] as $required) {
            if (! is_string($transport[$required] ?? null) || $transport[$required] === '') {
                return null;
            }
        }

        return filter_var($transport['from']['address'] ?? null, FILTER_VALIDATE_EMAIL) ? 'mobile_accounts' : null;
    }

    private function oneLine(mixed $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $value));
    }

    private function page(string $locale, array $state = [], int $status = 200): Response
    {
        $locales = array_keys(config('contact.slugs'));
        $alternates = collect($locales)->mapWithKeys(fn ($code) => [
            config("prayer_pages.locales.$code.language_tag", $code) => self::url($code),
        ])->all();

        return response()->view('contact.show', [
            'locale' => $locale,
            'locales' => $locales,
            'alternates' => $alternates,
            'dir' => config("blog.locales.$locale.dir", 'ltr'),
            'og' => config("blog.locales.$locale.og", 'en_US'),
            'email' => config('contact.recipient'),
            'token' => self::token(),
            'turnstileKey' => self::turnstileEnabled() ? config('contact.turnstile.site_key') : null,
            'status' => $state['status'] ?? null,
            'invalid' => $state['invalid'] ?? [],
            'old' => $state['old'] ?? [],
        ], $status);
    }
}
