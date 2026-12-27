<?php

namespace App\Notifications\Mobile;

use App\Models\Mobile\MobileAccount;
use App\Services\Mobile\AccountLocale;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

class AccountCode extends Notification
{
    use UsesAccountMailTransport;

    /** @param string $fallbackLocale used only when the account has no stored language */
    public function __construct(public readonly string $code, public readonly string $purpose, public readonly string $fallbackLocale = 'en') {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $locale = $notifiable instanceof MobileAccount
            ? AccountLocale::forAccount($notifiable, $this->fallbackLocale)
            : $this->fallbackLocale;
        // Greeting, tagline and signature are shared with the welcome email.
        $copy = array_merge(Lang::get('mobile_welcome', [], $locale), Lang::get('mobile_code', [], $locale));
        $purpose = $this->purpose === 'verify' ? 'verify' : 'reset';
        foreach (['title', 'eyebrow', 'intro'] as $key) {
            $copy[$key] = $copy[$purpose.'_'.$key];
        }
        $name = trim((string) ($notifiable->name ?? ''));
        if ($name === '') {
            $copy['greeting'] = str_replace(' :name', '', $copy['greeting']);
        }

        return $this->usingAccountTransport((new MailMessage)
            ->subject('SalaTime — '.$copy['title'])
            ->view(['html' => 'mail.mobile.code', 'text' => 'mail.mobile.code-text'], [
                'name' => $name,
                'code' => $this->code,
                'siteUrl' => 'https://salatime.net',
                'locale' => $locale,
                'direction' => in_array($locale, ['ar', 'fa', 'ur'], true) ? 'rtl' : 'ltr',
                'copy' => $copy,
            ]));
    }
}
