<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const PAID = ['paid', 'design_check', 'production', 'packing', 'shipped', 'delivered'];

    public function __invoke()
    {
        $today = Order::whereIn('status', self::PAID)->whereDate('paid_at', today());
        $yesterday = Order::whereIn('status', self::PAID)->whereDate('paid_at', today()->subDay());

        $days = collect(range(6, 0))->map(function ($ago) {
            $date = today()->subDays($ago);

            return [
                'label' => $date->translatedFormat('D'),
                'total' => (int) Order::whereIn('status', self::PAID)->whereDate('paid_at', $date)->sum('total'),
            ];
        });

        $top = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereIn('status', self::PAID))
            ->selectRaw('name, count(*) as sold, max(price) as price')
            ->groupBy('name')->orderByDesc('sold')->limit(5)->get();

        return view('admin.dashboard', [
            'revenueToday' => (int) (clone $today)->sum('total'),
            'revenueYesterday' => (int) (clone $yesterday)->sum('total'),
            'ordersToday' => Order::whereDate('created_at', today())->count(),
            'needAction' => Order::whereIn('status', ['paid', 'design_check', 'production', 'packing'])->count(),
            'pending' => Order::where('status', Order::PENDING)->count(),
            'revisions' => OrderItem::where('design_status', 'revision')->whereHas('order', fn ($q) => $q->where('status', 'design_check'))->count(),
            'days' => $days,
            'top' => $top,
            'latest' => Order::with('items')->latest()->limit(6)->get(),
        ]);
    }

    /** Simpan pilihan tampilan (terang/gelap/otomatis) di akun admin. */
    public function theme(Request $request)
    {
        $data = $request->validate(['theme' => ['required', 'in:light,dark,auto']]);
        $request->user()->update(['theme' => $data['theme']]);

        return response()->json(['ok' => true]);
    }
}
