<?php

namespace App\Services\Monitoring;

use App\Models\Order;
use App\Models\PageView;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/** Ringkasan dari tabel page_views (tab "Catatan sendiri"). */
class TrafficStats
{
    public const RANGES = [7 => '7 hari', 30 => '30 hari', 90 => '90 hari'];

    public function summary(int $days): array
    {
        $days = array_key_exists($days, self::RANGES) ? $days : 7;
        $to = CarbonImmutable::today();
        $from = $to->subDays($days - 1);
        $base = fn () => PageView::whereBetween('day', [$from->toDateString(), $to->toDateString()]);

        $byDay = $base()->selectRaw('day, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('day')->get()->keyBy(fn ($r) => CarbonImmutable::parse($r->day)->toDateString());

        $daily = collect(CarbonPeriod::create($from, $to))->map(fn ($d) => [
            'date' => CarbonImmutable::parse($d),
            'views' => (int) ($byDay[$d->toDateString()]->views ?? 0),
            'visitors' => (int) ($byDay[$d->toDateString()]->visitors ?? 0),
        ])->values();

        $ok = fn () => $base()->where('status', 200);
        $visitors = $daily->sum('visitors');
        $orders = Order::whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->count();

        return [
            'from' => $from,
            'to' => $to,
            'days' => $days,
            'daily' => $daily,
            'totals' => [
                'views' => $daily->sum('views'),
                'visitors' => $visitors,
                'orders' => $orders,
                'conversion' => $visitors ? round($orders / $visitors * 100, 2) : 0,
                'avg_ms' => (int) round((float) $ok()->avg('response_ms')),
                'not_found' => $base()->where('status', 404)->count(),
                'server_errors' => $base()->where('status', '>=', 500)->count(),
                'signed_in_pct' => ($n = $base()->count()) ? round($base()->where('signed_in', true)->count() / $n * 100) : 0,
            ],
            'pages' => $ok()->selectRaw('path, count(*) as views, count(distinct visitor) as visitors')
                ->groupBy('path')->orderByDesc('views')->limit(10)->get(),
            'slow' => $ok()->whereNotNull('response_ms')->selectRaw('path, count(*) as views, avg(response_ms) as avg_ms, max(response_ms) as max_ms')
                ->groupBy('path')->havingRaw('count(*) >= 3')->orderByDesc('avg_ms')->limit(5)->get(),
            'referrers' => $base()->selectRaw("coalesce(referrer, '') as referrer, count(distinct visitor) as visitors")
                ->groupBy('referrer')->orderByDesc('visitors')->limit(8)->get(),
            'campaigns' => $base()->whereNotNull('utm_source')->selectRaw('utm_source, count(distinct visitor) as visitors')
                ->groupBy('utm_source')->orderByDesc('visitors')->limit(6)->get(),
            'devices' => $base()->selectRaw('device, count(distinct visitor) as visitors')->groupBy('device')->orderByDesc('visitors')->get(),
            'countries' => $base()->whereNotNull('country')->selectRaw('country, count(distinct visitor) as visitors')
                ->groupBy('country')->orderByDesc('visitors')->limit(6)->get(),
            'missing' => $base()->where('status', 404)->selectRaw('path, count(*) as hits, max(viewed_at) as last_at')
                ->groupBy('path')->orderByDesc('hits')->limit(8)->get(),
            'today' => [
                'views' => PageView::where('day', $to->toDateString())->count(),
                'last_hour' => PageView::where('viewed_at', '>=', now()->subHour())->count(),
                'active' => PageView::where('viewed_at', '>=', now()->subMinutes(5))->distinct()->count('visitor'),
            ],
        ];
    }
}
