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

    /** Persen diskon untuk kode promo, atau null bila kode tidak berlaku. */
    public static function promoPercent(?string $code, ?int $subtotal = null): ?int
    {
        return \App\Models\Promo::usable($code, $subtotal)?->percent;
    }

    /**
     * Rincian biaya. Selalu dihitung di server dari harga produk di database.
     *
     * @param  Collection<int, array<string, mixed>>  $items  baris keranjang terpilih
     * @return array{subtotal:int, discount:int, shipping:int, fee:int, total:int}
     */
    public static function quote(Collection $items, int $shipping, ?string $promo = null): array
    {
        $subtotal = (int) $items->sum('price');
        $percent = self::promoPercent($promo, $subtotal) ?? 0;
        $discount = (int) round($subtotal * $percent / 100);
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

        $courier = $data['shipping'];
        $quote = self::quote($items, (int) $courier['price'], $data['promo'] ?? null);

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
                'payment_method' => $data['bayar'] ?? 'invoice',
                'recipient_name' => $data['penerima'],
                'recipient_phone' => $data['hp'],
                'province' => $data['prov'],
                'city' => $data['kota'],
                'district' => $data['kec'],
                'postal_code' => $data['pos'],
                'destination_id' => $data['destination'] ?? null,
                'weight' => $data['weight'] ?? null,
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

            if ($order->promo_code) {
                \App\Models\Promo::where('code', $order->promo_code)->increment('used_count');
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
                if ($this->expire($order)) {
                    $count++;
                }
            });

        return $count;
    }

    /** Menandai satu pesanan kedaluwarsa. Hanya berlaku untuk pesanan yang masih menunggu bayar. */
    public function expire(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();

            if (! $order->isPending()) {
                return false;
            }

            $order->update(['status' => Order::EXPIRED]);
            $order->payment?->update(['status' => 'expired']);
            $this->log($order, Order::EXPIRED, 'Pembayaran kedaluwarsa', 'Batas waktu pembayaran terlewati.');

            return true;
        });
    }

    /** Menyamakan status dengan gateway (tombol "Cek status" dan pengaman bila webhook terlambat). */
    public function syncWithGateway(Order $order): ?string
    {
        $status = $this->gateway->status($order);

        match ($status) {
            'paid' => $this->markPaid($order),
            'expired' => $this->expire($order),
            default => null,
        };

        return $status;
    }

    /**
     * Memajukan pesanan satu tahap (panel admin). Masuk produksi hanya bila
     * semua desain disetujui; dikirim wajib nomor resi.
     */
    public function advance(Order $order, ?string $trackingNumber = null): void
    {
        $next = $order->nextStage();

        if (! $next) {
            throw ValidationException::withMessages(['status' => 'Pesanan ini tidak bisa dimajukan.']);
        }

        if ($next === 'production' && ! $order->loadMissing('items')->designsApproved()) {
            throw ValidationException::withMessages(['status' => 'Setujui semua file desain dulu sebelum masuk produksi.']);
        }

        if ($next === 'shipped' && blank($trackingNumber)) {
            throw ValidationException::withMessages(['tracking_number' => 'Isi nomor resi dulu.']);
        }

        DB::transaction(function () use ($order, $next, $trackingNumber) {
            $order->update(array_filter([
                'status' => $next,
                'tracking_number' => $next === 'shipped' ? trim($trackingNumber) : null,
                'shipped_at' => $next === 'shipped' ? now() : null,
            ]));
            $note = $next === 'shipped' ? $order->courier_label.' · resi '.$order->tracking_number : null;
            $this->log($order, $next, Order::LABELS[$next], $note);
        });

        Mail::to($order->user)->queue(new \App\Mail\OrderStatusChanged($order->fresh()));
    }

    /** Setujui atau minta revisi satu file desain. Pesanan yang baru dibayar pindah ke "Desain diperiksa". */
    public function reviewDesign(OrderItem $item, string $decision, ?string $note = null): void
    {
        $order = $item->order;

        if (! in_array($order->status, [Order::PAID, 'design_check'], true)) {
            throw ValidationException::withMessages(['design' => 'Desain hanya bisa diperiksa sebelum produksi.']);
        }

        DB::transaction(function () use ($item, $order, $decision, $note) {
            $item->update(['design_status' => $decision, 'design_note' => $decision === 'revision' ? $note : null]);

            if ($order->status === Order::PAID) {
                $order->update(['status' => 'design_check']);
                $this->log($order, 'design_check', Order::LABELS['design_check']);
            }

            if ($decision === 'revision') {
                $this->log($order, 'design_check', 'Desain perlu direvisi', $item->name.($note ? ': '.$note : ''));
            }
        });
    }

    /** Membatalkan pesanan yang belum dikirim. Pesanan yang sudah dibayar ditandai perlu refund. */
    public function cancel(Order $order, ?string $reason = null): void
    {
        if (in_array($order->status, ['shipped', 'delivered', Order::CANCELLED, Order::EXPIRED], true)) {
            throw ValidationException::withMessages(['status' => 'Pesanan ini tidak bisa dibatalkan.']);
        }

        $wasPaid = $order->status !== Order::PENDING;

        DB::transaction(function () use ($order, $reason, $wasPaid) {
            $order->update(['status' => Order::CANCELLED, 'refund_status' => $wasPaid ? 'pending' : null]);
            $this->log($order, Order::CANCELLED, 'Pesanan dibatalkan', trim(($reason ?? '').($wasPaid ? ' Dana akan dikembalikan.' : '')) ?: null);
        });

        Mail::to($order->user)->queue(new \App\Mail\OrderStatusChanged($order->fresh()));
    }

    /** Admin mencatat bahwa dana sudah dikembalikan ke pelanggan. */
    public function markRefunded(Order $order, string $note): void
    {
        if ($order->refund_status !== 'pending') {
            throw ValidationException::withMessages(['refund' => 'Pesanan ini tidak menunggu refund.']);
        }

        DB::transaction(function () use ($order, $note) {
            $order->update(['refund_status' => 'done', 'refund_note' => $note, 'refunded_at' => now()]);
            $this->log($order, Order::CANCELLED, 'Dana dikembalikan', $note);
        });
    }

    /** Pelanggan mengunggah file revisi untuk item yang diminta revisi. */
    public function resubmitDesign(OrderItem $item, \Illuminate\Http\UploadedFile $file): void
    {
        $order = $item->order;

        if ($order->status !== 'design_check' || $item->design_status !== 'revision') {
            throw ValidationException::withMessages(['design' => 'File ini tidak sedang diminta revisi.']);
        }

        $path = $file->store('designs', 'local');

        DB::transaction(function () use ($item, $order, $file, $path) {
            $item->update([
                'design_file_path' => $path,
                'design_file_name' => $file->getClientOriginalName(),
                'design_status' => 'pending',
                'design_note' => null,
                'design_revision' => $item->design_revision + 1,
            ]);
            $this->log($order, 'design_check', 'File revisi diunggah', $item->name.' (revisi ke-'.$item->design_revision.')');
        });
    }

    private function log(Order $order, string $status, string $title, ?string $note = null): void
    {
        // created_at diisi dari aplikasi (zona waktu app), bukan CURRENT_TIMESTAMP database yang UTC
        $order->logs()->create(['status' => $status, 'title' => $title, 'note' => $note, 'created_at' => now()]);
    }

    private function newNumber(): string
    {
        do {
            $number = 'CP-'.now()->format('ym').'-'.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while (Order::where('number', $number)->exists());

        return $number;
    }
}
