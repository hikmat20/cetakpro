<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\CloudflareAnalytics;
use App\Services\Monitoring\ServerHealth;
use App\Services\Monitoring\TrafficStats;
use Illuminate\Http\Request;

/** Monitoring: tab Cloudflare dan tab catatan sendiri, plus ringkasan kondisi server. */
class MonitoringController extends Controller
{
    public function index(Request $request, CloudflareAnalytics $cloudflare, TrafficStats $traffic, ServerHealth $health)
    {
        $tab = $request->query('tab') === 'internal' ? 'internal' : 'cloudflare';
        $checks = $health->checks();

        $data = [
            'tab' => $tab,
            'checks' => $checks,
            'health' => $health->summary($checks),
            'cfConfigured' => $cloudflare->configured(),
            'hostname' => $cloudflare->hostname(),
        ];

        if ($tab === 'cloudflare') {
            $days = (int) $request->query('rentang', 7);
            $days = array_key_exists($days, CloudflareAnalytics::RANGES) ? $days : 7;

            return view('admin.monitoring.index', $data + [
                'days' => $days,
                'ranges' => CloudflareAnalytics::RANGES,
                'cf' => $cloudflare->traffic($days),
                'tunnel' => $cloudflare->tunnel(),
            ]);
        }

        $days = (int) $request->query('rentang', 7);
        $days = array_key_exists($days, TrafficStats::RANGES) ? $days : 7;

        return view('admin.monitoring.index', $data + [
            'days' => $days,
            'ranges' => TrafficStats::RANGES,
            'stats' => $traffic->summary($days),
            'retention' => (int) config('shop.traffic.retention_days'),
            'tracking' => (bool) config('shop.traffic.enabled'),
        ]);
    }

    public function refresh(Request $request, CloudflareAnalytics $cloudflare)
    {
        $cloudflare->forget();
        cache()->forget('monitor:uploads-size');

        return redirect()->route('admin.monitoring.index', $request->only('tab', 'rentang'))
            ->with('toast', 'Data monitoring dimuat ulang.');
    }
}
