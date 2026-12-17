<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/produk/{product:slug}/rekomendasi', [ProductController::class, 'recommendationsPage'])->name('products.recommendations');

Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
Route::post('/keranjang/pilih', [CartController::class, 'select'])->name('cart.select');
Route::post('/keranjang/hapus-terpilih', [CartController::class, 'removeSelected'])->name('cart.removeSelected');
Route::post('/keranjang/{id}/hapus', [CartController::class, 'remove'])->name('cart.remove');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::post('/checkout/promo', [CheckoutController::class, 'promo'])->name('checkout.promo');
Route::get('/checkout/lokasi', [CheckoutController::class, 'locations'])->middleware('throttle:40,1')->name('checkout.locations');
Route::get('/checkout/ongkir', [CheckoutController::class, 'rates'])->middleware('throttle:40,1')->name('checkout.rates');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/pembayaran/{order:number}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/pembayaran/{order:number}/cek', [PaymentController::class, 'check'])->middleware('throttle:20,1')->name('payments.check');
    Route::post('/pembayaran/{order:number}/simulasi', [PaymentController::class, 'simulate'])->name('payments.simulate');
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order:number}', [OrderController::class, 'show'])->name('orders.show');
});

// Lacak pesanan: pengguna masuk melihat daftar pesanannya; tamu diminta masuk dulu.
Route::get('/lacak', fn () => redirect()->route(auth()->check() ? 'orders.index' : 'login'))->name('tracking');

Route::post('/webhook/pembayaran', [WebhookController::class, 'payment'])->name('webhook.payment');
Route::post('/webhook/xendit', [WebhookController::class, 'xendit'])->name('webhook.xendit');

/*
|--------------------------------------------------------------------------
| Pratinjau mockup statis (pembanding desain)
|--------------------------------------------------------------------------
*/
Route::get('/mockup', function () {
    return response(
        File::get(base_path('design/mockup/cetakpro-mockup.html')),
        200,
        ['Content-Type' => 'text/html; charset=UTF-8']
    );
})->name('mockup');
