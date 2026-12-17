<?php

namespace App\Http\Controllers;

use App\Models\Order;

class OrderController extends Controller
{
    public function index()
    {
        return view('orders.index', [
            'orders' => auth()->user()->orders()->withCount('items')->get(),
        ]);
    }

    public function show(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 404);

        return view('orders.show', ['order' => $order->load('items', 'logs', 'payment')]);
    }
}
