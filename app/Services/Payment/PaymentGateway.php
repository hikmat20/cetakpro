<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;

/**
 * Kontrak adaptor payment gateway. Untuk Midtrans atau Xendit, buat kelas baru
 * yang mengimplementasikan ini, daftarkan di AppServiceProvider, lalu set
 * PAYMENT_GATEWAY di .env.
 */
interface PaymentGateway
{
    /** Nama adaptor, disimpan di kolom payments.gateway. */
    public function name(): string;

    /** Membuat tagihan untuk pesanan dan mengembalikan catatan pembayarannya. */
    public function charge(Order $order): Payment;
}
