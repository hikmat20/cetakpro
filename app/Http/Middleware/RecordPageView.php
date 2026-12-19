<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat kunjungan halaman toko (bukan admin, bukan bot, bukan AJAX).
 * Penulisan ke database dilakukan di terminate(), setelah respons terkirim,
 * jadi tidak menambah waktu muat halaman pengunjung.
 */
class RecordPageView
{
    private const SKIP = ['admin', 'admin/*', 'webhook/*', 'up', 'sitemap.xml', 'robots.txt', 'keluar', 'checkout/*', 'pembayaran/*/cek'];

    private const BOTS = '/bot|crawl|spider|slurp|preview|monitor|uptime|curl|wget|python|httpclient|headless|lighthouse|facebookexternalhit|whatsapp|telegram|go-http|okhttp|java\//i';

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('_pv_start', microtime(true));
        $response = $next($request);
        $request->attributes->set('_pv_ms', (int) round((microtime(true) - $request->attributes->get('_pv_start')) * 1000));

        return $response;
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('shop.traffic.enabled') || ! $this->shouldRecord($request, $response)) {
            return;
        }

        rescue(fn () => PageView::create($this->row($request, $response)), report: false);
    }

    private function shouldRecord(Request $request, Response $response): bool
    {
        $status = $response->getStatusCode();

        return $request->isMethod('GET')
            && ($status === 200 || $status >= 400)
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->ajax() && ! $request->expectsJson()
            && ! $request->is(...self::SKIP)
            && ! in_array(strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose'))), ['prefetch', 'prerender'], true)
            && ! preg_match(self::BOTS, (string) $request->userAgent())
            && $request->userAgent() !== null
            && ! $request->user()?->isAdmin();
    }

    private function row(Request $request, Response $response): array
    {
        $now = now();
        $ua = (string) $request->userAgent();
        $ip = $request->header('CF-Connecting-IP') ?: $request->ip();
        $country = strtoupper((string) $request->header('CF-IPCountry'));

        return [
            'day' => $now->toDateString(),
            'viewed_at' => $now,
            'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 255),
            'route' => mb_substr((string) $request->route()?->getName(), 0, 80) ?: null,
            'status' => $response->getStatusCode(),
            'response_ms' => $request->attributes->get('_pv_ms'),
            'referrer' => $this->referrer($request),
            'utm_source' => mb_substr((string) $request->query('utm_source'), 0, 60) ?: null,
            'device' => match (true) {
                (bool) preg_match('/ipad|tablet/i', $ua) => 'tablet',
                (bool) preg_match('/mobi|android|iphone/i', $ua) => 'mobile',
                default => 'desktop',
            },
            'country' => preg_match('/^[A-Z]{2}$/', $country) && $country !== 'XX' ? $country : null,
            'visitor' => substr(hash('sha256', $now->toDateString().'|'.$ip.'|'.$ua.'|'.config('app.key')), 0, 16),
            'signed_in' => $request->user() !== null,
        ];
    }

    /** Hanya domain perujuk dari luar; navigasi di dalam toko tidak dihitung sebagai rujukan. */
    private function referrer(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        if (! $host || strcasecmp($host, $request->getHost()) === 0) {
            return null;
        }

        return mb_substr(preg_replace('/^www\./i', '', strtolower($host)), 0, 120);
    }
}
