<?php

namespace Tests\Feature;

use App\Models\Mobile\MobileAccount;
use App\Notifications\Mobile\AccountCode;
use App\Services\Mobile\AccountLocale;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class MobileAccountCodeMailTest extends TestCase
{
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => ':memory:',
                'cache.default' => 'array',
                'mail.default' => 'array',
                'mail.mailers.mobile_accounts' => [],
                'mobile_auth.enabled' => true,
                'mobile_auth.mail_enabled' => true,
            ]);
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /** @dataProvider codeEmails */
    public function test_codes_use_the_account_language_for_every_part_of_the_email(string $locale, string $purpose): void
    {
        app()->setLocale($locale === 'fr' ? 'en' : 'fr');
        (new MobileAccount(['name' => 'Amine & Lina', 'email' => 'reader@example.test', 'locale' => $locale]))
            ->notify(new AccountCode('012345', $purpose));
        $email = $this->lastEmail();
        $html = $email->getHtmlBody();
        $text = $email->getTextBody();
        $copy = (require lang_path($locale.'/mobile_code.php')) + (require lang_path($locale.'/mobile_welcome.php'));

        $this->assertSame('SalaTime — '.$copy[$purpose.'_title'], $email->getSubject());
        $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.(in_array($locale, ['ar', 'fa', 'ur'], true) ? 'rtl' : 'ltr').'"', $html);
        foreach ([$purpose.'_title', $purpose.'_eyebrow', $purpose.'_intro', 'preheader', 'tagline', 'code_label', 'expiry', 'ignore', 'farewell', 'team', 'reason', 'privacy'] as $key) {
            $this->assertStringContainsString(e($copy[$key]), $html, $locale.' HTML '.$key);
            if (! in_array($key, [$purpose.'_eyebrow', 'preheader', 'tagline'], true)) {
                $this->assertStringContainsString($copy[$key], $text, $locale.' text '.$key);
            }
        }
        $this->assertStringContainsString('012345', $html);
        $this->assertStringContainsString('012345', $text);
        $this->assertStringContainsString('Amine & Lina', $text);
        $this->assertStringNotContainsString(':name', $html.$text);
        if ($locale !== 'fr') {
            foreach (['Bonjour', 'Votre code', 'Politique de confidentialité'] as $french) {
                $this->assertStringNotContainsString($french, $html.$text);
            }
        }
        if ($directory = getenv('MAIL_PREVIEW_DIR')) {
            file_put_contents($directory.'/'.$purpose.'-'.$locale.'.html', $html);
        }
    }

    public static function codeEmails(): iterable
    {
        foreach (AccountLocale::SUPPORTED as $locale) {
            foreach (['verify', 'reset'] as $purpose) {
                yield $locale.' '.$purpose => [$locale, $purpose];
            }
        }
    }

    public function test_every_language_has_the_same_code_translations(): void
    {
        $keys = array_keys(require lang_path('en/mobile_code.php'));
        foreach (AccountLocale::SUPPORTED as $locale) {
            $copy = require lang_path($locale.'/mobile_code.php');
            $this->assertSame($keys, array_keys($copy), $locale);
            $this->assertStringContainsString('15', $copy['expiry'], $locale);
        }
    }

    public function test_a_missing_name_leaves_a_clean_greeting(): void
    {
        (new MobileAccount(['email' => 'reader@example.test', 'locale' => 'en']))->notify(new AccountCode('012345', 'reset'));
        $this->assertStringContainsString('Hello,', $this->lastEmail()->getTextBody());
        $this->assertStringContainsString('Hello,</h1>', $this->lastEmail()->getHtmlBody());
    }

    public function test_requested_codes_follow_the_stored_language_and_old_accounts_follow_the_request(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        (require database_path('migrations/2019_12_14_000001_create_personal_access_tokens_table.php'))->up();
        (require database_path('migrations/2026_09_12_190000_create_mobile_accounts_tables.php'))->up();
        (require database_path('migrations/2026_10_06_010000_add_locale_to_mobile_accounts.php'))->up();

        $this->postJson('/api/mobile/auth/register', [
            'name' => 'Amine', 'email' => 'reader@example.test', 'locale' => 'ar',
            'password' => 'secure-password-123', 'password_confirmation' => 'secure-password-123',
        ])->assertCreated();
        $verification = Mail::mailer('array')->getSymfonyTransport()->messages()->first()->getOriginalMessage();
        $this->assertSame('SalaTime — تأكيد عنوان بريدك الإلكتروني', $verification->getSubject());

        // The stored language wins over the header of the request.
        $this->forgotPassword('es');
        $this->assertSame('SalaTime — إعادة تعيين كلمة المرور', $this->lastEmail()->getSubject());

        // Accounts created before the language was stored.
        DB::table('mobile_accounts')->update(['locale' => null]);
        $this->forgotPassword('es');
        $this->assertSame('SalaTime — Restablece tu contraseña', $this->lastEmail()->getSubject());
        $this->forgotPassword('de');
        $this->assertSame('SalaTime — Reset your password', $this->lastEmail()->getSubject());
    }

    private function forgotPassword(string $language): void
    {
        $this->postJson('/api/mobile/auth/forgot-password', ['email' => 'reader@example.test'], ['Accept-Language' => $language])->assertOk();
    }

    private function lastEmail(): Email
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    }
}
