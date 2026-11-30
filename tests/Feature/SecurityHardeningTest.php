<?php

namespace Tests\Feature;

use App\Http\Resources\Quran\Settings\SettingsResourceCollection;
use App\Mail\Auth\PasswordResetMail;
use App\Mail\User\UserInvitationMail;
use App\Models\User;
use App\Support\SafeHtml;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
                'cache.default' => 'array', 'mail.default' => 'array', 'queue.default' => 'sync', 'logging.default' => 'null',
                'theme29.installed' => true]);
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('invitation_token')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->timestamps();
        });
        Schema::create('password_reset_tokens', function ($table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
        Cache::flush();
        Mail::fake();
    }

    private function admin(): User
    {
        return User::query()->forceCreate(['first_name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'Old-Password-123!', 'is_admin' => true]);
    }

    private function mailedToken(): string
    {
        $mail = Mail::sent(PasswordResetMail::class)->merge(Mail::queued(PasswordResetMail::class))->first();
        $this->assertNotNull($mail);
        parse_str((string) parse_url($mail->content()->with['resetLink'], PHP_URL_QUERY), $query);

        return $query['token'];
    }

    public function test_password_reset_tokens_are_random_hashed_and_expire(): void
    {
        $this->admin();

        $unknown = $this->postJson('/forget-password', ['email' => 'nobody@example.test'])->assertOk()->json('message');
        $known = $this->postJson('/forget-password', ['email' => 'admin@example.test'])->assertOk()->json('message');
        $this->assertSame($unknown, $known, 'The answer must not reveal which emails have an account.');

        $token = $this->mailedToken();
        $this->assertSame(64, strlen($token));
        $stored = DB::table('password_reset_tokens')->value('token');
        $this->assertSame(hash('sha256', $token), $stored);

        $this->get('/password/reset?email=admin@example.test&token='.$stored)->assertDontSee('app-reset-password', false);
        $this->get('/password/reset?email=admin@example.test&token='.$token)->assertOk()->assertSee($token, false);

        DB::table('password_reset_tokens')->update(['created_at' => Carbon::now()->subMinutes(21)]);
        $this->get('/password/reset?email=admin@example.test&token='.$token)->assertDontSee('app-reset-password', false);
        $this->postJson('/password/reset', ['email' => 'admin@example.test', 'token' => $token, 'password' => 'New-Password-456!x', 'confirm_password' => 'New-Password-456!x'])
            ->assertForbidden()->assertJson(['message' => 'Invalid or expired token']);

        DB::table('password_reset_tokens')->update(['created_at' => Carbon::now()]);
        $this->postJson('/password/reset', ['email' => 'admin@example.test', 'token' => $token, 'password' => 'New-Password-456!x', 'confirm_password' => 'New-Password-456!x'])
            ->assertOk();
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_admin_login_is_rate_limited(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', ['email' => 'admin@example.test', 'password' => 'wrong'])->assertStatus(422);
        }
        $this->postJson('/login', ['email' => 'admin@example.test', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_invitation_tokens_are_hashed_and_expire(): void
    {
        $token = str_repeat('a', 64);
        $user = User::query()->forceCreate(['first_name' => 'Invited', 'email' => 'invited@example.test', 'invitation_token' => hash('sha256', $token)]);

        $this->get('/join/user?email=invited@example.test&invitation_token='.base64_encode('invited@example.test-invitation-from-token'))->assertForbidden();
        $this->get('/join/user?email=invited@example.test&invitation_token='.hash('sha256', $token))->assertForbidden();
        $this->get('/join/user?email=invited@example.test&invitation_token='.$token)->assertOk()->assertDontSee(hash('sha256', $token));

        $user->forceFill(['created_at' => Carbon::now()->subDays(8)])->save();
        $this->get('/join/user?email=invited@example.test&invitation_token='.$token)->assertForbidden();

        $mail = new UserInvitationMail($user, $token);
        $this->assertStringContainsString('invitation_token='.$token, $mail->content()->with['invitationLink']);
    }

    public function test_disabled_and_private_api_routes_are_not_public(): void
    {
        $this->postJson('/api/ai/chat', ['message' => 'hi'])->assertNotFound();
        $this->postJson('/api/ai/generate-names', [])->assertNotFound();
        $this->getJson('/api/payment-methods')->assertNotFound();
        $this->getJson('/api/donation-list?email=a@example.test')->assertNotFound();
        $this->postJson('/api/donation/sslcommerz/success', ['status' => 'VALID'])->assertNotFound();
        foreach (['/api/dashboard', '/api/get-region-info', '/api/get-country-info'] as $uri) {
            $this->assertContains($this->getJson($uri)->status(), [401, 302]);
        }
    }

    public function test_public_settings_do_not_expose_api_keys(): void
    {
        preg_match_all("/resource\\['([a-z_]+)'\\]/", file_get_contents(app_path('Http/Resources/Quran/Settings/SettingsResourceCollection.php')), $keys);
        $settings = array_fill_keys($keys[1], '') + ['google_map_key' => encrypt('maps'), 'islamic_name_api_key' => encrypt('ai')];
        $data = (new SettingsResourceCollection(collect($settings)))->toArray(request());
        $this->assertArrayNotHasKey('google_map_key', $data);
        $this->assertArrayNotHasKey('islamic_name_api_key', $data);
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
        $this->get('https://salatime.net/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_api_server_errors_do_not_leak_details(): void
    {
        // No chapters table in the test database: the controller catches the
        // SQL error and used to return its message to the client.
        $response = $this->getJson('/api/chapters')->assertStatus(500);
        $this->assertSame('Something went wrong. Please try again later.', $response->json('message'));
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
    }

    public function test_rich_text_is_sanitized(): void
    {
        $clean = SafeHtml::clean('<h2 class="t">Title</h2><p onclick="x()">Hi <a href="javascript:alert(1)">bad</a> <a href="https://example.com" target="_blank">ok</a></p>'
            .'<script>alert(1)</script><iframe src="https://evil"></iframe><img src="x" onerror="alert(1)"><svg onload="alert(1)"></svg><custom>kept text</custom>');
        $this->assertStringContainsString('<h2 class="t">Title</h2>', $clean);
        $this->assertStringContainsString('<a href="https://example.com" target="_blank" rel="noopener noreferrer">ok</a>', $clean);
        $this->assertStringContainsString('kept text', $clean);
        foreach (['onclick', 'javascript:', '<script', '<iframe', 'onerror', '<svg', 'onload', '<custom'] as $bad) {
            $this->assertStringNotContainsString($bad, $clean);
        }
        $this->assertSame('<p>été — مرحبا</p>', SafeHtml::clean('<p>été — مرحبا</p>'));
    }
}
