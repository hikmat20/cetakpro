<?php

namespace App\Services;

use App\Mail\OrderPlaced;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Payment\PaymentGateway;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private PaymentGateway $gateway) {}

    public static function courier(string $code): ?array
    {
        return collect(config('shop.couriers'))->firstWhere('code', $code);
    }

    /** Persen diskon untuk kode promo, atau null bila kode tidak dikenal. */
    public static function promoPercent(?string $code): ?int
    {
        $code = strtoupper(trim((string) $code));

        return $code !== '' ? config('shop.promos.'.$code) : null;
    }

    /**
     * Rincian biaya. Selalu dihitung di server dari harga produk di database.
     *
     * @param  Collection<int, array<string, mixed>>  $items  baris keranjang terpilih
     * @return array{subtotal:int, discount:int, shipping:int, fee:int, total:int}
     */
    public static function quote(Collection $items, string $courierCode, ?string $promo = null): array
    {
        $subtotal = (int) $items->sum('price');
        $percent = self::promoPercent($promo) ?? 0;
        $discount = (int) round($subtotal * $percent / 100);
        $shipping = (int) (self::courier($courierCode)['price'] ?? 0);
        $fee = (int) config('shop.service_fee');

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'fee' => $fee,
            'total' => $subtotal - $discount + $shipping + $fee,
        ];
    }

    /**
     * Membuat pesanan, item, tagihan, dan riwayat status dalam satu transaksi.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $data  hasil validasi checkout
     */
    public function place(User $user, Collection $items, array $data): Order
    {
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Pilih produk di keranjang terlebih dahulu.']);
        }

        $courier = self::courier($data['kurir']);
        $quote = self::quote($items, $data['kurir'], $data['promo'] ?? null);

        $order = DB::transaction(function () use ($user, $items, $data, $courier, $quote) {
            $order = Order::create([
                'number' => $this->newNumber(),
                'user_id' => $user->id,
                'status' => Order::PENDING,
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'shipping_cost' => $quote['shipping'],
                'service_fee' => $quote['fee'],
                'total' => $quote['total'],
                'promo_code' => $quote['discount'] > 0 ? strtoupper(trim($data['promo'])) : null,
                'courier_code' => $courier['code'],
                'courier_label' => $courier['label'],
                'payment_method' => $data['bayar'],
                'recipient_name' => $data['penerima'],
                'recipient_phone' => $data['hp'],
                'province' => $data['prov'],
                'city' => $data['kota'],
                'district' => $data['kec'],
                'postal_code' => $data['pos'],
                'address' => $data['almt'],
                'expires_at' => now()->addHours((int) config('shop.payment_expiry_hours')),
            ]);

            foreach ($items as $row) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $row['product']->id,
                    'name' => $row['product']->name,
                    'spec' => $row['spec'],
                    'image' => $row['product']->image,
                    'price' => $row['price'],
                    'design_file_path' => $row['file_path'] ?? null,
                    'design_file_name' => $row['file_name'] ?? null,
                    'note' => $row['note'] ?? null,
                ]);
            }

            $this->gateway->charge($order);
            $this->log($order, Order::PENDING, 'Pesanan dibuat', 'Pesanan berhasil dibuat dan menunggu pembayaran.');

            return $order;
        });

        Mail::to($user)->queue(new OrderPlaced($order));

        return $order;
    }

    /** Menandai lunas. Aman dipanggil berulang (webhook sering terkirim lebih dari sekali). */
    public function markPaid(Order $order, ?string $reference = null): bool
    {
        return DB::transaction(function () use ($order, $reference) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();

            if (! $order->isPending()) {
                return false;
            }

            $order->update(['status' => Order::PAID, 'paid_at' => now()]);
            $order->payment?->update([
                'status' => 'paid',
                'paid_at' => now(),
                'reference' => $reference ?: $order->payment->reference,
            ]);
            $this->log($order, Order::PAID, 'Pembayaran dikonfirmasi', 'Pembayaran diterima.');

            return true;
        });
    }

    /** Menandai kedaluwarsa pesanan yang lewat batas bayar. Mengembalikan jumlahnya. */
    public function expireOverdue(): int
    {
        $count = 0;

        Order::where('status', Order::PENDING)
            ->where('expires_at', '<', now())
            ->get()
            ->each(function (Order $order) use (&$count) {
                DB::transaction(function () use ($order, &$count) {
                    $order->update(['status' => Order::EXPIRED]);
                    $order->payment?->update(['status' => 'expired']);
                    $this->log($order, Order::EXPIRED, 'Pembayaran kedaluwarsa', 'Batas waktu pembayaran terlewati.');
                    $count++;
                });
            });

        return $count;
    }

    private function log(Order $order, string $status, string $title, ?string $note = null): void
    {
        $order->logs()->create(['status' => $status, 'title' => $title, 'note' => $note]);
    }

    private function newNumber(): string
    {
        do {
            $number = 'CP-'.now()->format('ym').'-'.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (Order::where('number', $number)->exists());

        return $number;
    }
}
