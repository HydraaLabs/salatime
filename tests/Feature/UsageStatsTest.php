<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsageStatsTest extends TestCase
{
    private string $credentials;

    public function createApplication(): Application
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
                'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
                'cache.default' => 'array', 'session.driver' => 'array', 'logging.default' => 'null',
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
            $table->string('email');
            $table->timestamps();
        });
        Schema::create('roles', function ($table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_default')->default(false);
        });
        Schema::create('role_user', function ($table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('user_id');
        });
        Cache::flush();
        Http::preventStrayRequests();
        // Last hour of the Moroccan day (GMT): an outdated tz database says the 29th.
        Carbon::setTestNow('2026-12-28 23:30:00');
        CarbonImmutable::setTestNow('2026-12-28 23:30:00');

        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $key);
        $this->credentials = tempnam(sys_get_temp_dir(), 'ga4');
        file_put_contents($this->credentials, json_encode(['client_email' => 'reader@example.test', 'private_key' => $key]));
        config(['usage_stats.property_id' => '123', 'usage_stats.credentials_path' => $this->credentials]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        unlink($this->credentials);
        parent::tearDown();
    }

    private function user(bool $admin): User
    {
        $user = User::query()->forceCreate(['first_name' => 'A', 'email' => 'a@example.test']);
        if ($admin) {
            $role = DB::table('roles')->insertGetId(['name' => 'App Admin', 'is_admin' => true, 'is_default' => true]);
            DB::table('role_user')->insert(['role_id' => $role, 'user_id' => $user->id]);
        }

        return $user;
    }

    private function report(array $rows): array
    {
        return ['metadata' => ['timeZone' => 'Africa/Casablanca'], 'rows' => array_map(fn ($row) => [
            'dimensionValues' => array_map(fn ($value) => ['value' => $value], $row[0]),
            'metricValues' => array_map(fn ($value) => ['value' => (string) $value], $row[1]),
        ], $rows)];
    }

    private function fakeGoogle(): void
    {
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'token']),
            'analyticsdata.googleapis.com/*' => Http::response(['reports' => [
                $this->report([
                    [['quran_reader', 'current'], [10]], [['quran_reader', 'previous'], [4]],
                    [['offline_quran_reader', 'current'], [5]], [['mosques', 'current'], [7]],
                    [['dua_detail', 'previous'], [3]], [['(not set)', 'current'], [99]],
                ]),
                $this->report([
                    [['20261227', 'quran_reader'], [6]], [['20261227', 'offline_quran_reader'], [5]],
                    [['20261221', 'quran_reader'], [4]],
                ]),
                $this->report([[['current'], [20, 30, 121]], [['previous'], [10, 15, 7]]]),
                $this->report([[['surah_search', 'current'], [2]]]),
                $this->report([[['Morocco'], [12]], [['France'], [8]]]),
            ]]),
        ]);
    }

    public function test_only_authorized_administrators_can_read_statistics(): void
    {
        $this->getJson('/usage-stats/data')->assertUnauthorized();
        $this->actingAs($this->user(false))->getJson('/usage-stats/data')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_screens_are_grouped_compared_and_cached(): void
    {
        $this->fakeGoogle();
        $this->actingAs($this->user(true));
        $data = $this->getJson('/usage-stats/data?days=7')->assertOk()->json('data');

        $groups = array_column($data['groups'], null, 'key');
        $this->assertSame(15, $groups['quran']['current']);
        $this->assertSame(4, $groups['quran']['previous']);
        $this->assertSame([4, 0, 0, 0, 0, 0, 11], $groups['quran']['daily']);
        $this->assertSame(7, $groups['mosques']['current']);
        $this->assertSame(['current' => 0, 'previous' => 3], array_intersect_key($groups['dua'], ['current' => 1, 'previous' => 1]));
        $this->assertSame('2026-12-21', $data['dates'][0]);
        $this->assertSame('2026-12-27', $data['dates'][6]);
        $this->assertSame(['current' => 20, 'previous' => 10], $data['totals']['users']);
        $this->assertSame(121, $data['totals']['views']['current']);
        $this->assertSame('quran_reader', $data['screens'][0]['key']);
        $this->assertNotContains('(not set)', array_column($data['screens'], 'key'));
        $this->assertSame(2, array_column($data['actions'], 'current', 'key')['surah_search']);
        $this->assertSame(['key' => 'Morocco', 'users' => 12], $data['countries'][0]);

        $this->getJson('/usage-stats/data?days=7')->assertOk();
        Http::assertSentCount(2);
        Http::assertSent(function (Request $request) {
            if ($request->url() !== 'https://oauth2.googleapis.com/token') {
                return false;
            }
            $decode = fn ($part) => base64_decode(strtr($part, '-_', '+/'));
            [$header, $claims, $signature] = explode('.', $request['assertion']);
            $key = openssl_pkey_get_private(json_decode(file_get_contents($this->credentials), true)['private_key']);
            $this->assertSame(1, openssl_verify("$header.$claims", $decode($signature), openssl_pkey_get_details($key)['key'], OPENSSL_ALGO_SHA256));
            $this->assertSame('https://www.googleapis.com/auth/analytics.readonly', json_decode($decode($claims), true)['scope']);

            return true;
        });
        Http::assertSent(function (Request $request) {
            if (! str_contains($request->url(), 'properties/123:batchRunReports')) {
                return false;
            }
            foreach ($request['requests'] as $report) {
                $platform = $report['dimensionFilter']['andGroup']['expressions'][0]['filter'];
                $this->assertSame('platform', $platform['fieldName']);
                $this->assertSame(['Android', 'iOS'], $platform['inListFilter']['values']);
            }
            $this->assertSame(['startDate' => '14daysAgo', 'endDate' => '8daysAgo', 'name' => 'previous'], $request['requests'][0]['dateRanges'][1]);

            return $request->hasHeader('Authorization', 'Bearer token');
        });
    }

    public function test_failures_are_reported_without_details_and_not_cached(): void
    {
        $this->actingAs($this->user(true));
        $answers = Http::sequence()->push(['error' => ['message' => 'secret detail']], 403)->push(['reports' => []]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'token']),
            'analyticsdata.googleapis.com/*' => $answers,
        ]);
        foreach ([1, 2] as $attempt) {
            $this->getJson('/usage-stats/data')->assertStatus(503)
                ->assertExactJson(['status' => false, 'code' => 'unavailable']);
        }
        Http::assertSentCount(4);

        config(['usage_stats.credentials_path' => null]);
        $this->getJson('/usage-stats/data')->assertStatus(503)->assertJson(['code' => 'not_configured']);
        $this->getJson('/usage-stats/data?days=5')->assertUnprocessable();
    }

    public function test_every_configured_group_and_action_has_a_label_in_each_admin_language(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $labels = json_decode(file_get_contents(resource_path("js/lang/modules/usage.$locale.json")), true)['usage'];
            $this->assertSame(array_keys(config('usage_stats.groups')), array_keys($labels['groups']));
            $this->assertSame(config('usage_stats.actions'), array_keys($labels['actions']));
            foreach (array_merge(...array_values(config('usage_stats.groups'))) as $screen) {
                $this->assertArrayHasKey($screen, $labels['screens']);
            }
        }
    }
}
