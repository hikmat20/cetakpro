<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Laporan penjualan berdasarkan tanggal bayar. Pesanan batal dan kedaluwarsa tidak dihitung. */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        return view('admin.reports.index', $this->data($from, $to) + [
            'from' => $from, 'to' => $to,
            'presets' => [
                'Bulan ini' => [now()->startOfMonth(), now()],
                'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
                '7 hari' => [now()->subDays(6), now()],
                '30 hari' => [now()->subDays(29), now()],
                'Tahun ini' => [now()->startOfYear(), now()],
            ],
        ]);
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $d = $this->data($from, $to);

        return response()->streamDownload(function () use ($d, $from, $to) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Laporan penjualan', $from->format('Y-m-d'), $to->format('Y-m-d')]);
            fputcsv($out, []);
            fputcsv($out, ['Tanggal', 'Pesanan', 'Omzet']);
            foreach ($d['daily'] as $row) {
                fputcsv($out, [$row['date']->format('Y-m-d'), $row['orders'], $row['revenue']]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Produk', 'Terjual', 'Pendapatan']);
            foreach ($d['products'] as $row) {
                fputcsv($out, [$row->name, $row->qty, $row->revenue]);
            }
            fclose($out);
        }, 'laporan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function range(Request $request): array
    {
        $request->validate(['dari' => ['nullable', 'date'], 'sampai' => ['nullable', 'date']]);
        $from = CarbonImmutable::parse($request->query('dari', now()->startOfMonth()->toDateString()))->startOfDay();
        $to = CarbonImmutable::parse($request->query('sampai', now()->toDateString()))->endOfDay();

        if ($to->lt($from)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->subDays(366)->startOfDay();
        }

        return [$from, $to];
    }

    private function data(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $paid = fn () => Order::whereIn('status', CustomerController::PAID)->whereBetween('paid_at', [$from, $to]);

        $byDay = $paid()->get(['paid_at', 'total'])->groupBy(fn ($o) => $o->paid_at->toDateString());
        $daily = collect(CarbonPeriod::create($from, $to))->map(fn ($date) => [
            'date' => $date,
            'orders' => $byDay->get($date->toDateString(), collect())->count(),
            'revenue' => (int) $byDay->get($date->toDateString(), collect())->sum('total'),
        ]);

        $items = fn () => OrderItem::query()->whereHas('order', fn ($o) => $o->whereIn('status', CustomerController::PAID)->whereBetween('paid_at', [$from, $to]));

        $products = $items()->select('name', DB::raw('count(*) as qty'), DB::raw('sum(price) as revenue'))
            ->groupBy('name')->orderByDesc('revenue')->limit(15)->get();

        $categories = $items()->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->select('categories.name', DB::raw('count(*) as qty'), DB::raw('sum(order_items.price) as revenue'))
            ->groupBy('categories.name')->orderByDesc('revenue')->get();

        $couriers = $paid()->select('courier_label', DB::raw('count(*) as n'), DB::raw('sum(shipping_cost) as cost'))
            ->groupBy('courier_label')->orderByDesc('n')->get();

        $count = $paid()->count();
        $revenue = (int) $paid()->sum('total');

        return [
            'summary' => [
                'revenue' => $revenue,
                'orders' => $count,
                'average' => $count ? (int) round($revenue / $count) : 0,
                'subtotal' => (int) $paid()->sum('subtotal'),
                'discount' => (int) $paid()->sum('discount'),
                'shipping' => (int) $paid()->sum('shipping_cost'),
                'fees' => (int) $paid()->sum('service_fee'),
                'customers' => $paid()->distinct('user_id')->count('user_id'),
                'cancelled' => Order::where('status', Order::CANCELLED)->whereBetween('updated_at', [$from, $to])->count(),
                'refundPending' => Order::where('refund_status', 'pending')->count(),
            ],
            'daily' => $daily,
            'products' => $products,
            'categories' => $categories,
            'couriers' => $couriers,
        ];
    }
}
