<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;

/** Adaptor uji coba: tidak menghubungi pihak luar, hanya menyiapkan nomor VA contoh. */
class SimulatedGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulated';
    }

    public function isHosted(): bool
    {
        return false;
    }

    public function status(Order $order): ?string
    {
        return null;
    }

    public function charge(Order $order): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'gateway' => $this->name(),
            'method' => $order->payment_method,
            'reference' => $order->payment_method === 'va' ? self::vaNumber($order, 0) : 'SIM-'.$order->number,
            'amount' => $order->total,
            'status' => 'pending',
        ]);
    }

    /** Nomor VA contoh yang selalu sama untuk pesanan dan bank yang sama. */
    public static function vaNumber(Order $order, int $bank): string
    {
        $banks = config('shop.banks');
        $prefix = $banks[$bank][1] ?? $banks[0][1];

        $digits = sprintf(
            '%010u%010u%010u',
            crc32($order->number.$bank),
            crc32('x'.$order->number.$bank),
            crc32('y'.$order->number.$bank)
        );

        return $prefix.' '.trim(chunk_split(substr($digits, 0, 12), 4, ' '));
    }
}
