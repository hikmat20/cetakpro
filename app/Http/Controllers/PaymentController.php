<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function show(Request $request, Order $order)
    {
        $this->authorizeOrder($order);
        $order->load('items', 'payment');

        return view('payments.show', [
            'order' => $order,
            'banks' => config('shop.banks'),
            'bank' => max(0, min((int) $request->query('bank', 0), count(config('shop.banks')) - 1)),
            'ewallets' => config('shop.ewallets'),
            'simulate' => config('shop.simulate_payment'),
        ]);
    }

    /** Tombol uji coba "Saya Sudah Bayar". Hanya aktif bila SIMULATE_PAYMENT=true. */
    public function simulate(Order $order, OrderService $orders)
    {
        $this->authorizeOrder($order);
        abort_unless(config('shop.simulate_payment'), 404);

        $orders->markPaid($order, 'SIM-'.$order->number);

        return redirect()->route('orders.show', $order)->with('toast', 'Pembayaran diterima. Pesanan Anda mulai diproses.');
    }

    private function authorizeOrder(Order $order): void
    {
        abort_unless($order->user_id === auth()->id(), 404);
    }
}
