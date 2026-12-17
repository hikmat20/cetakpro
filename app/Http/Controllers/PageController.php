<?php

namespace App\Http\Controllers;

use App\Support\Cart;

class PageController extends Controller
{
    /** Halaman sementara untuk fitur yang belum dibangun (Fase 2 dan 3). */
    public function checkout(Cart $cart)
    {
        if ($cart->selected()->isEmpty()) {
            return redirect()->route('cart.index');
        }

        return view('pages.soon', [
            'title' => 'Checkout segera hadir',
            'text' => 'Checkout satu halaman (pengiriman, pembayaran, dan pembuatan akun otomatis) dibangun pada Fase 2. Produk yang Anda pilih tetap tersimpan di keranjang.',
            'mockup' => '/mockup#checkout',
        ]);
    }
}
