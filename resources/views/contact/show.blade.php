@php
    $t = fn (string $key, array $replace = []) => __("contact.$key", $replace, $locale);
    $ui = \App\Http\Controllers\Quran\Blog\BlogPublicController::ui($locale);
    $canonical = \App\Http\Controllers\ContactController::url($locale);
    $tag = config("prayer_pages.locales.$locale.language_tag", $locale);
    $mailto = '<a href="mailto:'.e($email).'"><bdi>'.e($email).'</bdi></a>';
    $isInvalid = fn (string $name) => in_array($name, $invalid, true);
@endphp
<!DOCTYPE html>
<html lang="{{ $tag }}" dir="{{ $dir }}">
<head>
    @include('shared.google-analytics')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $t('title') }}</title>
    <meta name="description" content="{{ $t('description') }}">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="{{ $canonical }}">
    @foreach($locales as $alt)
    <link rel="alternate" hreflang="{{ config("prayer_pages.locales.$alt.language_tag", $alt) }}" href="{{ \App\Http\Controllers\ContactController::url($alt) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ \App\Http\Controllers\ContactController::url('en') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="{{ $og }}">
    <meta property="og:site_name" content="SalaTime">
    <meta property="og:title" content="{{ $t('title') }}">
    <meta property="og:description" content="{{ $t('description') }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ asset(config('seo.social_image')) }}">
    @if($turnstileKey)
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=20260827">
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'ContactPage',
        'name' => $t('heading'),
        'url' => $canonical,
        'inLanguage' => $tag,
        'mainEntity' => ['@type' => 'Organization', 'name' => 'SalaTime', 'url' => rtrim(config('seo.site_url'), '/').'/', 'email' => $email,
            'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'customer support', 'email' => $email, 'availableLanguage' => ['English', 'French', 'Arabic', 'Spanish', 'Bengali', 'Hindi']]],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", Tahoma, Arial, sans-serif; background: #f8faf9; color: #1a1f2e; line-height: 1.6; }
        .ct-hero { background: linear-gradient(135deg, #0a2e1e 0%, #1a5c38 60%, #0d3d26 100%); padding: 52px 20px 44px; text-align: center; color: #fff; }
        .ct-hero h1 { margin: 0 0 10px; font-size: 2rem; font-weight: 800; }
        .ct-hero p { margin: 0 auto; max-width: 620px; color: rgba(255,255,255,.75); }
        .ct-wrap { width: min(820px, calc(100% - 32px)); margin: 0 auto; padding: 40px 0 72px; display: grid; gap: 20px; }
        .ct-card { background: #fff; border: 1px solid #e8ecf0; border-radius: 16px; padding: 32px 36px; box-shadow: 0 2px 16px rgba(0,0,0,.05); }
        .ct-card h2 { margin: 0 0 8px; font-size: 1.1rem; color: #0a2e1e; }
        .ct-card p { margin: 0 0 12px; color: #374151; }
        .ct-card a { color: #1a5c38; }
        .ct-direct { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 12px; padding: 14px 16px; margin: 4px 0 22px; background: #f1f7f4; border-radius: 12px; }
        .ct-direct strong { color: #0a2e1e; }
        .ct-direct a { font-weight: 600; font-size: 1.05rem; }
        .ct-form { display: grid; gap: 16px; }
        .ct-form[hidden] { display: none; }
        .ct-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .ct-form label { display: block; font-weight: 600; font-size: .9rem; margin-bottom: 6px; color: #0a2e1e; }
        .ct-form input, .ct-form textarea { width: 100%; font: inherit; padding: 11px 13px; border: 1px solid #cfd8d3; border-radius: 10px; background: #fff; color: inherit; }
        .ct-form textarea { min-height: 170px; resize: vertical; }
        .ct-form input:focus, .ct-form textarea:focus { outline: 3px solid rgba(26,92,56,.25); border-color: #1a5c38; }
        .ct-form [aria-invalid="true"] { border-color: #c0392b; }
        .ct-hint { font-size: .82rem; color: #6b7280; margin-top: 4px; }
        .ct-hp { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; opacity: 0; }
        .ct-btn { justify-self: start; border: 0; border-radius: 10px; padding: 12px 22px; font: inherit; font-weight: 700; color: #fff; background: #1a5c38; cursor: pointer; }
        .ct-btn:hover { background: #0a2e1e; }
        .ct-btn:disabled { opacity: .6; cursor: wait; }
        .ct-note { font-size: .82rem; color: #6b7280; margin: 0; }
        .ct-alert { padding: 14px 16px; border-radius: 12px; margin: 0 0 18px; font-weight: 500; }
        .ct-alert--ok { background: #e8f6ee; color: #14532d; border: 1px solid #b7e1c8; }
        .ct-alert--err { background: #fdecea; color: #7f1d1d; border: 1px solid #f5c2bd; }
        .ct-footer { background: #0a2e1e; padding: 24px; text-align: center; color: rgba(255,255,255,.55); font-size: .8rem; }
        .ct-footer a { color: rgba(255,255,255,.7); text-decoration: none; margin: 0 8px; }
        .ct-footer a:hover { color: #d4a843; }
        @media (max-width: 640px) { .ct-row { grid-template-columns: 1fr; } .ct-card { padding: 24px 20px; } .ct-hero h1 { font-size: 1.6rem; } }
    </style>
</head>
<body>
@include('shared.site-header', ['alternates' => $alternates])

<div class="ct-hero">
    <h1>{{ $t('heading') }}</h1>
    <p>{{ $t('subtitle') }}</p>
</div>

<main class="ct-wrap">
    <section class="ct-card" aria-labelledby="ct-form-title">
        <h2 id="ct-form-title">{{ $t('heading') }}</h2>
        <p>{{ $t('intro') }}</p>
        <!--email_off-->
        <p class="ct-direct"><strong>{{ $t('email_label') }}</strong> {!! $mailto !!}</p>
        <!--/email_off-->

        @if($status === 'sent')
            <p class="ct-alert ct-alert--ok" role="status">{{ $t('sent') }}</p>
        @elseif($status === 'invalid')
            <p class="ct-alert ct-alert--err" role="alert">{{ $t('invalid') }}</p>
        @elseif($status === 'captcha')
            <p class="ct-alert ct-alert--err" role="alert">{{ $t('captcha') }}</p>
        @elseif(in_array($status, ['failed', 'throttled'], true))
            <!--email_off--><p class="ct-alert ct-alert--err" role="alert">{!! str_replace('%EMAIL%', $mailto, e($t($status, ['email' => '%EMAIL%']))) !!}</p><!--/email_off-->
        @endif

        @if($status !== 'sent')
        <noscript><p class="ct-alert ct-alert--err">{!! str_replace('%EMAIL%', $mailto, e($t('noscript', ['email' => '%EMAIL%']))) !!}</p></noscript>
        <form class="ct-form" method="post" action="/{{ config("contact.slugs.$locale") }}" data-contact-form data-token="{{ $token }}" data-min-ms="{{ (int) config('contact.min_seconds') * 1000 }}" hidden>
            <div class="ct-row">
                <div>
                    <label for="ct-name">{{ $t('name') }}</label>
                    <input id="ct-name" name="name" type="text" maxlength="100" autocomplete="name" required value="{{ $old['name'] ?? '' }}" @if($isInvalid('name')) aria-invalid="true" @endif>
                </div>
                <div>
                    <label for="ct-email">{{ $t('email') }}</label>
                    <input id="ct-email" name="email" type="email" maxlength="190" autocomplete="email" dir="ltr" required value="{{ $old['email'] ?? '' }}" @if($isInvalid('email')) aria-invalid="true" @endif>
                </div>
            </div>
            <div>
                <label for="ct-subject">{{ $t('subject') }}</label>
                <input id="ct-subject" name="subject" type="text" maxlength="150" required placeholder="{{ $t('subject_placeholder') }}" value="{{ $old['subject'] ?? '' }}" @if($isInvalid('subject')) aria-invalid="true" @endif>
            </div>
            <div>
                <label for="ct-message">{{ $t('message') }}</label>
                <textarea id="ct-message" name="message" minlength="10" maxlength="5000" required aria-describedby="ct-message-hint" @if($isInvalid('message')) aria-invalid="true" @endif>{{ $old['message'] ?? '' }}</textarea>
                <p class="ct-hint" id="ct-message-hint">{{ $t('message_hint') }}</p>
            </div>
            <div class="ct-hp" aria-hidden="true">
                <label for="ct-website">Website</label>
                <input id="ct-website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>
            <input type="hidden" name="token" value="">
            @if($turnstileKey)
            <div class="cf-turnstile" data-sitekey="{{ $turnstileKey }}" data-action="contact" data-language="{{ $tag }}"></div>
            @endif
            <button class="ct-btn" type="submit">{{ $t('send') }}</button>
            <p class="ct-note">{!! str_replace('%LINK%', '<a href="'.e(url('privacy-policy')).'">'.e($t('privacy_link')).'</a>', e($t('privacy', ['link' => '%LINK%']))) !!}</p>
        </form>
        @endif
    </section>

    <section class="ct-card" aria-labelledby="ct-topics-title">
        <h2 id="ct-topics-title">{{ $t('topics_heading') }}</h2>
        <p>{!! str_replace(['%SUPPORT%', '%BLOG%'], [
            '<a href="'.e(url('support')).'">'.e($t('support')).'</a>',
            '<a href="'.e(\App\Http\Controllers\Quran\Blog\BlogPublicController::url($locale)).'">'.e($t('blog')).'</a>',
        ], e($t('topics', ['support' => '%SUPPORT%', 'blog' => '%BLOG%']))) !!}</p>
    </section>
</main>

<footer class="ct-footer">
    <p>© {{ date('Y') }} SalaTime. {{ $ui['rights'] }}</p>
    <p style="margin-top:8px;">
        <a href="{{ rtrim(config('seo.site_url'), '/').'/'.($locale === 'en' ? '' : '?lang='.$locale) }}">{{ $ui['home'] }}</a>
        <a href="{{ url('privacy-policy') }}">{{ $ui['privacy'] }}</a>
        <a href="{{ url('terms-and-conditions') }}">{{ $ui['terms'] }}</a>
        <a href="{{ url('support') }}">{{ $ui['support'] }}</a>
    </p>
    @include('shared.source-links')
</footer>

@include('shared.language-picker-script')
<script>
(function () {
    var form = document.querySelector('[data-contact-form]');
    if (!form) return;
    form.hidden = false;
    var loaded = Date.now();
    var minMs = parseInt(form.dataset.minMs, 10) || 0;
    var sending = false;
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (sending) return;
        // Turnstile: wait for the visitor's check to finish (its widget fills this field).
        var captcha = form.querySelector('[name="cf-turnstile-response"]');
        if (form.querySelector('.cf-turnstile') && (!captcha || !captcha.value)) return;
        sending = true;
        form.querySelector('button[type=submit]').disabled = true;
        var wait = Math.max(0, minMs - (Date.now() - loaded));
        setTimeout(function () {
            form.elements.token.value = form.dataset.token;
            HTMLFormElement.prototype.submit.call(form);
        }, wait);
    });
})();
</script>
</body>
</html>
