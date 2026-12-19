<?php

namespace App\Services\Monitoring;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Data lalu lintas dari Cloudflare GraphQL Analytics API (dataset adaptif,
 * tersedia 30 hari di semua paket) dan status tunnel dari REST API.
 * Hasil di-cache 10 menit agar halaman admin cepat dan tidak membebani API.
 */
class CloudflareAnalytics
{
    public const RANGES = [1 => '24 jam', 7 => '7 hari', 30 => '30 hari'];

    private const TTL = 600;

    public function configured(): bool
    {
        return filled($this->cfg('api_token')) && filled($this->cfg('zone_id'));
    }

    public function tunnelConfigured(): bool
    {
        return filled($this->cfg('api_token')) && filled($this->cfg('account_id')) && filled($this->cfg('tunnel_id'));
    }

    public function hostname(): ?string
    {
        return $this->cfg('hostname') ?: null;
    }

    public function forget(): void
    {
        foreach (array_keys(self::RANGES) as $days) {
            Cache::forget($this->key("traffic:{$days}"));
        }
        Cache::forget($this->key('tunnel'));
    }

    /**
     * @return array{ok: bool, error?: string, fetched_at?: string, totals?: array, series?: array, countries?: array, statuses?: array, cache?: array, paths?: array}
     */
    public function traffic(int $days): array
    {
        if (! $this->configured()) {
            return ['ok' => false, 'error' => 'not_configured'];
        }
        $days = array_key_exists($days, self::RANGES) ? $days : 7;

        return $this->remember("traffic:{$days}", fn () => $this->fetchTraffic($days));
    }

    /** @return array{ok: bool, error?: string, status?: string, connections?: array, fetched_at?: string} */
    public function tunnel(): array
    {
        if (! $this->tunnelConfigured()) {
            return ['ok' => false, 'error' => 'not_configured'];
        }

        return $this->remember('tunnel', function () {
            $res = $this->http()->get("accounts/{$this->cfg('account_id')}/cfd_tunnel/{$this->cfg('tunnel_id')}");
            $json = $res->json() ?? [];
            if (! $res->successful() || ! ($json['success'] ?? false)) {
                return ['ok' => false, 'error' => $this->apiError($json, $res->status())];
            }
            $t = $json['result'] ?? [];

            return [
                'ok' => true,
                'name' => $t['name'] ?? null,
                'status' => $t['status'] ?? 'unknown',
                'connections' => collect($t['connections'] ?? [])->map(fn ($c) => [
                    'colo' => $c['colo_name'] ?? '-',
                    'version' => $c['client_version'] ?? '-',
                    // Disimpan sebagai teks: cache Laravel tidak mengizinkan objek dibaca ulang.
                    'opened_at' => $c['opened_at'] ?? null,
                    'pending' => (bool) ($c['is_pending_reconnect'] ?? false),
                ])->all(),
                'fetched_at' => now()->toIso8601String(),
            ];
        });
    }

    private function fetchTraffic(int $days): array
    {
        $until = CarbonImmutable::now('UTC')->startOfMinute();
        // Batas satu kueri 30 hari; sisakan beberapa menit agar tidak tepat di batas.
        $since = $days === 30 ? $until->subDays(30)->addMinutes(5) : $until->subDays($days);
        $bucket = $days === 1 ? 'datetimeHour' : 'date';

        $filter = '{datetime_geq: $since, datetime_lt: $until, requestSource: "eyeball"'.($this->hostname() ? ', clientRequestHTTPHost: $host' : '').'}';
        $query = <<<GQL
        query (\$zone: string, \$since: Time, \$until: Time, \$host: string) {
          viewer {
            zones(filter: {zoneTag: \$zone}) {
              series: httpRequestsAdaptiveGroups(limit: 1000, filter: {$filter}, orderBy: [{$bucket}_ASC]) { count dimensions { {$bucket} } sum { edgeResponseBytes visits } }
              countries: httpRequestsAdaptiveGroups(limit: 8, filter: {$filter}, orderBy: [count_DESC]) { count dimensions { clientCountryName } }
              statuses: httpRequestsAdaptiveGroups(limit: 12, filter: {$filter}, orderBy: [count_DESC]) { count dimensions { edgeResponseStatus } }
              cache: httpRequestsAdaptiveGroups(limit: 10, filter: {$filter}, orderBy: [count_DESC]) { count dimensions { cacheStatus } }
              paths: httpRequestsAdaptiveGroups(limit: 10, filter: {$filter}, orderBy: [count_DESC]) { count dimensions { clientRequestPath } }
            }
          }
        }
        GQL;

        $res = $this->http()->post('graphql', [
            'query' => $query,
            'variables' => array_filter([
                'zone' => $this->cfg('zone_id'),
                'since' => $since->format('Y-m-d\TH:i:s\Z'),
                'until' => $until->format('Y-m-d\TH:i:s\Z'),
                'host' => $this->hostname(),
            ]),
        ]);
        $json = $res->json() ?? [];

        if (! $res->successful() || ! empty($json['errors'])) {
            return ['ok' => false, 'error' => $this->apiError($json, $res->status())];
        }
        $zone = $json['data']['viewer']['zones'][0] ?? null;
        if ($zone === null) {
            return ['ok' => false, 'error' => 'Zone tidak ditemukan. Periksa CLOUDFLARE_ZONE_ID dan izin token.'];
        }

        $tz = config('app.timezone');
        $series = collect($zone['series'] ?? [])->map(fn ($r) => [
            'label' => $bucket === 'date'
                ? CarbonImmutable::parse($r['dimensions']['date'])->translatedFormat('j M')
                : CarbonImmutable::parse($r['dimensions']['datetimeHour'])->setTimezone($tz)->format('H:i'),
            'requests' => (int) $r['count'],
            'bytes' => (int) ($r['sum']['edgeResponseBytes'] ?? 0),
            'visits' => (int) ($r['sum']['visits'] ?? 0),
        ])->values();

        $statuses = collect($zone['statuses'] ?? [])->map(fn ($r) => ['status' => (int) $r['dimensions']['edgeResponseStatus'], 'requests' => (int) $r['count']]);
        $requests = $series->sum('requests');
        $cached = collect($zone['cache'] ?? [])->filter(fn ($r) => in_array($r['dimensions']['cacheStatus'], ['hit', 'stale', 'revalidated', 'updating'], true))->sum('count');

        return [
            'ok' => true,
            'fetched_at' => now()->toIso8601String(),
            'totals' => [
                'requests' => $requests,
                'visits' => $series->sum('visits'),
                'bytes' => $series->sum('bytes'),
                'cached_pct' => $requests ? round($cached / $requests * 100, 1) : 0,
                'errors_4xx' => $statuses->filter(fn ($s) => $s['status'] >= 400 && $s['status'] < 500)->sum('requests'),
                'errors_5xx' => $statuses->filter(fn ($s) => $s['status'] >= 500)->sum('requests'),
            ],
            'series' => $series->all(),
            'countries' => collect($zone['countries'] ?? [])->map(fn ($r) => ['country' => $r['dimensions']['clientCountryName'] ?: '-', 'requests' => (int) $r['count']])->all(),
            'statuses' => $statuses->all(),
            'cache' => collect($zone['cache'] ?? [])->map(fn ($r) => ['status' => $r['dimensions']['cacheStatus'] ?: '-', 'requests' => (int) $r['count']])->all(),
            'paths' => collect($zone['paths'] ?? [])->map(fn ($r) => ['path' => $r['dimensions']['clientRequestPath'], 'requests' => (int) $r['count']])->all(),
        ];
    }

    /** Hasil sukses di-cache 10 menit; kegagalan hanya 1 menit agar cepat pulih. */
    private function remember(string $key, callable $fetch): array
    {
        $cacheKey = $this->key($key);
        if (is_array($hit = Cache::get($cacheKey))) {
            return $hit;
        }
        try {
            $data = $fetch();
        } catch (Throwable $e) {
            report($e);
            $data = ['ok' => false, 'error' => 'Tidak bisa menghubungi Cloudflare: '.$e->getMessage()];
        }
        Cache::put($cacheKey, $data, $data['ok'] ? self::TTL : 60);

        return $data;
    }

    private function apiError(array $json, int $status): string
    {
        $msg = $json['errors'][0]['message'] ?? null;

        return match (true) {
            $status === 401, $status === 403 => 'Token ditolak Cloudflare ('.$status.'). Periksa CLOUDFLARE_API_TOKEN dan izinnya.'.($msg ? ' Pesan: '.$msg : ''),
            $msg !== null => 'Cloudflare: '.$msg,
            default => 'Cloudflare menjawab HTTP '.$status.'.',
        };
    }

    private function http()
    {
        return Http::baseUrl(rtrim((string) $this->cfg('base_url'), '/').'/')
            ->withToken((string) $this->cfg('api_token'))
            ->acceptJson()->timeout(12)->connectTimeout(5);
    }

    private function cfg(string $key): mixed
    {
        return config("shop.cloudflare.{$key}");
    }

    private function key(string $suffix): string
    {
        return 'monitor:cf:'.md5((string) $this->cfg('zone_id').'|'.$this->hostname()).':'.$suffix;
    }
}
