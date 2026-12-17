<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Xendit Invoice (POST /v2/invoices). Pelanggan membayar di halaman invoice Xendit
 * yang memuat VA, QRIS, e-wallet, dan kartu. external_id = nomor pesanan.
 */
class XenditGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'xendit';
    }

    public function isHosted(): bool
    {
        return true;
    }

    public function charge(Order $order): Payment
    {
        $user = $order->user;

        try {
            $response = $this->client()->post('/v2/invoices', [
                'external_id' => $order->number,
                'amount' => $order->total,
                'currency' => 'IDR',
                'description' => 'Pesanan CetakPro '.$order->number,
                'payer_email' => $user->email,
                'customer' => array_filter([
                    'given_names' => $order->recipient_name,
                    'email' => $user->email,
                    'mobile_number' => $user->phone,
                ]),
                'invoice_duration' => (int) config('shop.payment_expiry_hours') * 3600,
                'success_redirect_url' => route('orders.show', $order),
                'failure_redirect_url' => route('payments.show', $order),
            ]);
        } catch (ConnectionException $e) {
            throw new PaymentGatewayException('Xendit tidak terjangkau.', 0, $e);
        }

        if ($response->failed() || ! $response->json('invoice_url')) {
            throw new PaymentGatewayException('Xendit menolak pembuatan invoice ('.$response->status().'): '.$response->json('message'));
        }

        return Payment::create([
            'order_id' => $order->id,
            'gateway' => $this->name(),
            'method' => 'invoice',
            'reference' => (string) $response->json('id'),
            'amount' => $order->total,
            'status' => 'pending',
            'payload' => ['invoice_url' => $response->json('invoice_url'), 'expiry_date' => $response->json('expiry_date')],
        ]);
    }

    public function status(Order $order): ?string
    {
        $reference = $order->payment?->reference;

        if (! $reference) {
            return null;
        }

        try {
            $response = $this->client()->get('/v2/invoices/'.$reference);
        } catch (ConnectionException) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        return match ($response->json('status')) {
            'PAID', 'SETTLED' => 'paid',
            'EXPIRED' => 'expired',
            default => 'pending',
        };
    }

    private function client(): PendingRequest
    {
        return Http::withBasicAuth((string) config('shop.xendit.secret_key'), '')
            ->baseUrl(rtrim(config('shop.xendit.base_url'), '/'))
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }
}
