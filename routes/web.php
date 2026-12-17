<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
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

Route::get('/checkout', [PageController::class, 'checkout'])->name('checkout');

/*
|--------------------------------------------------------------------------
| Sementara: halaman Fase 2 dan 3 masih memakai mockup
|--------------------------------------------------------------------------
| Masuk, lacak pesanan, dan checkout dibangun pada fase berikutnya. Sampai
| saat itu tautannya diarahkan ke halaman yang sama di mockup statis.
*/
Route::redirect('/masuk', '/mockup#masuk')->name('login');
Route::redirect('/lacak', '/mockup#tracking')->name('tracking');

Route::get('/mockup', function () {
    return response(
        File::get(base_path('design/mockup/cetakpro-mockup.html')),
        200,
        ['Content-Type' => 'text/html; charset=UTF-8']
    );
})->name('mockup');
