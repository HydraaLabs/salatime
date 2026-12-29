<?php

namespace App\Services\Analytics;

use App\Services\Prayer\PrayerPageService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Aggregated app usage read from the Google Analytics Data API. Only totals per
 * screen, day and country are requested: no user or installation identifier.
 */
class UsageStatsService
{
    private const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function configured(): bool
    {
        $path = config('usage_stats.credentials_path');

        return preg_match('/\A[0-9]+\z/', (string) config('usage_stats.property_id')) === 1
            && is_string($path) && is_file($path) && is_readable($path);
    }

    /** @throws \Throwable when Google cannot be reached or refuses the request */
    public function report(int $days): array
    {
        $key = 'usage-stats:'.config('usage_stats.property_id').':'.$days;

        // Failures throw, so only complete reports are ever cached.
        return Cache::remember($key, config('usage_stats.cache_seconds'), fn () => $this->build($days));
    }

    private function build(int $days): array
    {
        $current = ['startDate' => $days.'daysAgo', 'endDate' => 'yesterday', 'name' => 'current'];
        $previous = ['startDate' => (2 * $days).'daysAgo', 'endDate' => ($days + 1).'daysAgo', 'name' => 'previous'];

        [$screens, $daily, $totals, $actions, $countries] = $this->batch([
            $this->request(['unifiedScreenName'], ['screenPageViews'], [$current, $previous]),
            $this->request(['date', 'unifiedScreenName'], ['screenPageViews'], [$current]),
            $this->request([], ['activeUsers', 'sessions', 'screenPageViews'], [$current, $previous]),
            $this->request(['eventName'], ['eventCount'], [$current, $previous], config('usage_stats.actions')),
            $this->request(['country'], ['activeUsers'], [$current]) + [
                'orderBys' => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]],
            ],
        ]);

        $screenCounts = $this->compared($screens);
        unset($screenCounts['(not set)'], $screenCounts['']);
        $actionCounts = $this->compared($actions);
        $dates = $this->dates($days, $daily['metadata']['timeZone'] ?? config('app.timezone'));
        $perDay = [];
        foreach ($daily['rows'] ?? [] as $row) {
            [$date, $screen] = array_column($row['dimensionValues'], 'value');
            $perDay[$screen][$date] = (int) $row['metricValues'][0]['value'];
        }

        $groups = [];
        foreach (config('usage_stats.groups') as $name => $members) {
            $series = [];
            foreach ($dates as $date) {
                $series[] = array_sum(array_map(fn ($screen) => $perDay[$screen][$date] ?? 0, $members));
            }
            $groups[] = [
                'key' => $name,
                'current' => array_sum(array_map(fn ($screen) => $screenCounts[$screen]['current'] ?? 0, $members)),
                'previous' => array_sum(array_map(fn ($screen) => $screenCounts[$screen]['previous'] ?? 0, $members)),
                'daily' => $series,
            ];
        }

        uasort($screenCounts, fn ($a, $b) => $b['current'] <=> $a['current']);

        return [
            'days' => $days,
            'dates' => array_map(fn ($date) => substr($date, 0, 4).'-'.substr($date, 4, 2).'-'.substr($date, 6), $dates),
            'totals' => $this->totals($totals),
            'groups' => $groups,
            'screens' => $this->rows($screenCounts),
            'actions' => $this->rows(array_replace(
                array_fill_keys(config('usage_stats.actions'), ['current' => 0, 'previous' => 0]),
                $actionCounts,
            )),
            'countries' => array_map(fn ($row) => [
                'key' => $row['dimensionValues'][0]['value'],
                'users' => (int) $row['metricValues'][0]['value'],
            ], array_slice($countries['rows'] ?? [], 0, 10)),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function request(array $dimensions, array $metrics, array $ranges, ?array $events = null): array
    {
        // The property also receives the website: keep the two app streams only.
        $filters = [$this->inList('platform', ['Android', 'iOS'])];
        if ($events !== null) {
            $filters[] = $this->inList('eventName', $events);
        }

        return [
            'dimensions' => array_map(fn ($name) => ['name' => $name], $dimensions),
            'metrics' => array_map(fn ($name) => ['name' => $name], $metrics),
            'dateRanges' => $ranges,
            'dimensionFilter' => ['andGroup' => ['expressions' => $filters]],
            'limit' => 20000,
        ];
    }

    private function inList(string $field, array $values): array
    {
        return ['filter' => ['fieldName' => $field, 'inListFilter' => ['values' => $values]]];
    }

    private function batch(array $requests): array
    {
        $url = 'https://analyticsdata.googleapis.com/v1beta/properties/'
            .config('usage_stats.property_id').':batchRunReports';
        $response = Http::withToken($this->accessToken())->acceptJson()
            ->connectTimeout(5)->timeout(15)->post($url, ['requests' => $requests]);
        $reports = $response->json('reports');
        if (! $response->successful() || ! is_array($reports) || count($reports) !== count($requests)) {
            throw new RuntimeException('Google Analytics answered '.$response->status().': '
                .($response->json('error.message') ?? 'unexpected response'));
        }

        return $reports;
    }

    private function accessToken(): string
    {
        $account = json_decode((string) file_get_contents(config('usage_stats.credentials_path')), true);
        if (! is_array($account) || ! isset($account['client_email'], $account['private_key'])) {
            throw new RuntimeException('The Analytics credentials file is not a service account key.');
        }
        $now = time();
        // Signed with OpenSSL directly: the JWT package is not in the versioned vendor/.
        $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $unsigned = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode(json_encode([
            'iss' => $account['client_email'], 'scope' => self::SCOPE, 'aud' => self::TOKEN_URL,
            'iat' => $now, 'exp' => $now + 3600,
        ], JSON_UNESCAPED_SLASHES));
        $privateKey = openssl_pkey_get_private($account['private_key']);
        if ($privateKey === false || ! openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('The Analytics private key cannot be used.');
        }
        $assertion = $unsigned.'.'.$encode($signature);
        $response = Http::asForm()->acceptJson()->connectTimeout(5)->timeout(10)->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]);
        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token)) {
            throw new RuntimeException('Google refused the Analytics service account ('.$response->status().'): '
                .($response->json('error_description') ?? 'no detail'));
        }

        return $token;
    }

    /** @return array<string, array{current: int, previous: int}> */
    private function compared(array $report): array
    {
        $counts = [];
        foreach ($report['rows'] ?? [] as $row) {
            // With several date ranges Google appends the range name last.
            [$name, $range] = array_column($row['dimensionValues'], 'value');
            $counts[$name] ??= ['current' => 0, 'previous' => 0];
            $counts[$name][$range] = (int) $row['metricValues'][0]['value'];
        }

        return $counts;
    }

    private function totals(array $report): array
    {
        $totals = [];
        foreach (['users', 'sessions', 'views'] as $index => $name) {
            $totals[$name] = ['current' => 0, 'previous' => 0];
            foreach ($report['rows'] ?? [] as $row) {
                $totals[$name][$row['dimensionValues'][0]['value']] = (int) $row['metricValues'][$index]['value'];
            }
        }

        return $totals;
    }

    private function rows(array $counts): array
    {
        return array_map(fn ($key) => ['key' => (string) $key] + $counts[$key], array_keys($counts));
    }

    /** @return list<string> the period's days as YYYYMMDD, in the property's time zone */
    private function dates(int $days, string $timezone): array
    {
        // Hosts with an outdated tz database still place Morocco at UTC+1.
        $today = app(PrayerPageService::class)->cityNow($timezone)->startOfDay();

        return array_map(fn ($ago) => $today->subDays($ago)->format('Ymd'), range($days, 1));
    }
}
