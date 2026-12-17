<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;

/**
 * Kontrak adaptor payment gateway. Adaptor baru dibuat dengan mengimplementasikan
 * ini, didaftarkan di AppServiceProvider, lalu dipilih lewat PAYMENT_GATEWAY.
 */
interface PaymentGateway
{
    /** Nama adaptor, disimpan di kolom payments.gateway. */
    public function name(): string;

    /** true bila pelanggan memilih cara bayar di halaman milik gateway (bukan di checkout kita). */
    public function isHosted(): bool;

    /**
     * Membuat tagihan untuk pesanan dan mengembalikan catatan pembayarannya.
     *
     * @throws PaymentGatewayException
     */
    public function charge(Order $order): Payment;

    /**
     * Status terkini di sisi gateway: 'paid', 'expired', atau 'pending'.
     * null bila gateway tidak mendukung pengecekan.
     */
    public function status(Order $order): ?string;
}
