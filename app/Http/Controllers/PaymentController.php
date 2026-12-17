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
            'hosted' => $order->payment?->gateway === 'xendit',
            'invoiceUrl' => $order->payment?->payload['invoice_url'] ?? null,
        ]);
    }

    /** Tombol "Cek status pembayaran": tanya gateway langsung, berguna bila webhook belum sampai. */
    public function check(Order $order, OrderService $orders)
    {
        $this->authorizeOrder($order);
        $status = $orders->syncWithGateway($order);
        $order->refresh();

        if ($order->status === Order::PAID) {
            return redirect()->route('orders.show', $order)->with('toast', 'Pembayaran diterima. Pesanan Anda mulai diproses.');
        }

        return back()->with('toast', $status === null
            ? 'Status belum bisa dicek. Coba lagi nanti.'
            : 'Pembayaran belum kami terima. Selesaikan dulu pembayarannya.');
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
