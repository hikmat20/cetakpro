<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        return view('orders.index', [
            'orders' => auth()->user()->orders()->withCount('items')->latest()->get(),
        ]);
    }

    public function show(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 404);

        return view('orders.show', ['order' => $order->load('items', 'logs', 'payment')]);
    }

    /** Unggah ulang file desain setelah admin meminta revisi. */
    public function resubmit(Request $request, Order $order, OrderItem $item, OrderService $orders)
    {
        abort_unless($order->user_id === auth()->id() && $item->order_id === $order->id, 404);

        $request->validate(
            ['file' => ['required', 'file', 'extensions:pdf,ai,psd,jpg,jpeg,png', 'max:51200']],
            ['file.required' => 'Pilih file revisi.', 'file.extensions' => 'Format file: PDF, AI, PSD, JPG, atau PNG.', 'file.max' => 'Ukuran file maksimal 50 MB.']
        );

        $orders->resubmitDesign($item, $request->file('file'));

        return back()->with('toast', 'File revisi terkirim. Tim kami akan memeriksanya.');
    }
}
