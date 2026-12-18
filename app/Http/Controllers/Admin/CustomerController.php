<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /** Status yang dihitung sebagai belanja (sudah dibayar dan tidak dibatalkan). */
    public const PAID = ['paid', 'design_check', 'production', 'packing', 'shipped', 'delivered'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $sort = in_array($request->query('urut'), ['belanja', 'pesanan', 'baru'], true) ? $request->query('urut') : 'baru';

        $customers = User::where('role', 'customer')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
            ->withCount(['orders as paid_orders_count' => fn ($o) => $o->whereIn('status', self::PAID)])
            ->withSum(['orders as spent' => fn ($o) => $o->whereIn('status', self::PAID)], 'total')
            ->withMax('orders as last_order_at', 'created_at')
            ->when($sort === 'belanja', fn ($query) => $query->orderByDesc('spent'))
            ->when($sort === 'pesanan', fn ($query) => $query->orderByDesc('paid_orders_count'))
            ->when($sort === 'baru', fn ($query) => $query->latest())
            ->paginate(25)->withQueryString();

        return view('admin.customers.index', compact('customers', 'q', 'sort'));
    }

    public function show(User $customer)
    {
        abort_if($customer->isAdmin(), 404);

        $orders = $customer->orders()->with('items')->latest()->get();
        $paid = $orders->whereIn('status', self::PAID);

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'spent' => (int) $paid->sum('total'),
            'paidCount' => $paid->count(),
            'quotes' => \App\Models\QuoteRequest::where('user_id', $customer->id)->orWhere('email', $customer->email)->latest()->get(),
        ]);
    }
}
