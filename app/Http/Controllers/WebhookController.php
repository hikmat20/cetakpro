<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

/**
 * Penerima notifikasi pembayaran dari gateway. Permintaan harus menyertakan
 * header X-Signature = HMAC-SHA256 dari isi permintaan dengan PAYMENT_WEBHOOK_SECRET.
 * Saat memasang Midtrans/Xendit, ganti pemeriksaan tanda tangan ini dengan
 * yang diwajibkan gateway tersebut.
 */
class WebhookController extends Controller
{
    public function payment(Request $request, OrderService $orders)
    {
        $secret = config('shop.webhook_secret');

        if (! $secret) {
            return response()->json(['message' => 'Webhook belum dikonfigurasi.'], 503);
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if (! hash_equals($expected, (string) $request->header('X-Signature'))) {
            return response()->json(['message' => 'Tanda tangan tidak valid.'], 403);
        }

        $order = Order::where('number', $request->input('order_number'))->first();

        if (! $order) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if ($request->input('status') === 'paid') {
            $orders->markPaid($order, $request->input('reference'));
        }

        return response()->json(['ok' => true]);
    }
}
