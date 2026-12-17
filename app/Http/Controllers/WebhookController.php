<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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

    /**
     * Callback Invoice Xendit. Xendit tidak menandatangani isi pesan; ia mengirim
     * token verifikasi dashboard apa adanya di header x-callback-token.
     */
    public function xendit(Request $request, OrderService $orders)
    {
        $token = config('shop.xendit.callback_token');

        if (! $token) {
            return response()->json(['message' => 'Webhook belum dikonfigurasi.'], 503);
        }

        if (! hash_equals((string) $token, (string) $request->header('x-callback-token'))) {
            return response()->json(['message' => 'Token tidak valid.'], 403);
        }

        $order = Order::where('number', $request->input('external_id'))->first();

        if (! $order) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $status = $request->input('status');

        if (in_array($status, ['PAID', 'SETTLED'], true)) {
            $paid = $request->input('paid_amount', $request->input('amount'));

            if ($paid !== null && (int) $paid !== (int) $order->total) {
                Log::warning('Nominal Xendit tidak cocok', ['order' => $order->number, 'paid' => $paid, 'total' => $order->total]);

                return response()->json(['message' => 'Nominal tidak cocok.'], 422);
            }

            $orders->markPaid($order, $request->input('id'));
        } elseif ($status === 'EXPIRED') {
            $orders->expire($order);
        }

        return response()->json(['ok' => true]);
    }
}
