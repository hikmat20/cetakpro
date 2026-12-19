<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SitemapController;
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
    Route::post('/pesanan/{order:number}/revisi/{item}', [OrderController::class, 'resubmit'])->middleware('throttle:10,1')->name('orders.resubmit');
});

// Lacak pesanan: pengguna masuk melihat daftar pesanannya; tamu diminta masuk dulu.
Route::get('/lacak', \App\Http\Controllers\TrackingController::class)->middleware('throttle:30,1')->name('tracking');

Route::post('/webhook/pembayaran', [WebhookController::class, 'payment'])->name('webhook.payment');
Route::post('/webhook/xendit', [WebhookController::class, 'xendit'])->name('webhook.xendit');

Route::get('/halaman/{page}', [PageController::class, 'show'])->name('pages.show');

Route::middleware('guest')->group(function () {
    Route::get('/lupa-sandi', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-sandi', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/akun', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/akun', [AccountController::class, 'update'])->name('account.update');
    Route::put('/akun/sandi', [AccountController::class, 'password'])->middleware('throttle:10,1')->name('account.password');
});

Route::get('/penawaran', [\App\Http\Controllers\QuoteController::class, 'create'])->name('quotes.create');
Route::post('/penawaran', [\App\Http\Controllers\QuoteController::class, 'store'])->middleware('throttle:5,1')->name('quotes.store');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

/*
|--------------------------------------------------------------------------
| Panel admin (Blade). Operator: dashboard dan pesanan. Pemilik: semuanya.
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::post('/tampilan', [Admin\DashboardController::class, 'theme'])->name('theme');

    Route::get('/penawaran', [Admin\QuoteController::class, 'index'])->name('quotes.index');
    Route::get('/penawaran/{quote}', [Admin\QuoteController::class, 'show'])->name('quotes.show');
    Route::put('/penawaran/{quote}', [Admin\QuoteController::class, 'update'])->name('quotes.update');
    Route::get('/penawaran/{quote}/unduh', [Admin\QuoteController::class, 'download'])->name('quotes.download');

    Route::get('/pelanggan', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('/pelanggan/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');

    Route::get('/pesanan', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/ekspor', [Admin\OrderController::class, 'export'])->name('orders.export');
    Route::get('/pesanan/{order:number}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order:number}/maju', [Admin\OrderController::class, 'advance'])->name('orders.advance');
    Route::post('/pesanan/{order:number}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');
    Route::post('/pesanan/{order:number}/batal', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order:number}/cek', [Admin\OrderController::class, 'check'])->name('orders.check');
    Route::post('/pesanan/{order:number}/desain/{item}', [Admin\OrderController::class, 'design'])->name('orders.design');
    Route::get('/pesanan/{order:number}/desain/{item}/unduh', [Admin\OrderController::class, 'download'])->name('orders.download');

    Route::middleware('admin:owner')->group(function () {
        Route::get('/laporan', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/ekspor', [Admin\ReportController::class, 'export'])->name('reports.export');

        Route::get('/monitoring', [Admin\MonitoringController::class, 'index'])->name('monitoring.index');
        Route::post('/monitoring/muat-ulang', [Admin\MonitoringController::class, 'refresh'])->name('monitoring.refresh');

        Route::get('/produk', [Admin\ProductController::class, 'index'])->name('products.index');
        Route::get('/produk/baru', [Admin\ProductController::class, 'create'])->name('products.create');
        Route::post('/produk', [Admin\ProductController::class, 'store'])->name('products.store');
        Route::get('/produk/{product}/ubah', [Admin\ProductController::class, 'edit'])->name('products.edit');
        Route::put('/produk/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
        Route::post('/produk/{product}/aktif', [Admin\ProductController::class, 'toggle'])->name('products.toggle');

        Route::get('/kategori/{category:slug?}', [Admin\CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/kategori/{category:slug}', [Admin\CategoryController::class, 'update'])->name('categories.update');

        Route::get('/menu', [Admin\MenuController::class, 'index'])->name('menu.index');
        Route::post('/menu', [Admin\MenuController::class, 'store'])->name('menu.store');
        Route::put('/menu/{item}', [Admin\MenuController::class, 'update'])->name('menu.update');
        Route::post('/menu/{item}/{direction}', [Admin\MenuController::class, 'move'])->whereIn('direction', ['naik', 'turun'])->name('menu.move');
        Route::delete('/menu/{item}', [Admin\MenuController::class, 'destroy'])->name('menu.destroy');

        Route::get('/promo', [Admin\PromoController::class, 'index'])->name('promos.index');
        Route::post('/promo', [Admin\PromoController::class, 'store'])->name('promos.store');
        Route::post('/promo/{promo}/aktif', [Admin\PromoController::class, 'toggle'])->name('promos.toggle');

        Route::get('/halaman', [Admin\PageController::class, 'index'])->name('pages.index');
        Route::get('/halaman/baru', [Admin\PageController::class, 'create'])->name('pages.create');
        Route::post('/halaman', [Admin\PageController::class, 'store'])->name('pages.store');
        Route::get('/halaman/{page}/ubah', [Admin\PageController::class, 'edit'])->name('pages.edit');
        Route::put('/halaman/{page}', [Admin\PageController::class, 'update'])->name('pages.update');

        Route::get('/seo', [Admin\SeoController::class, 'index'])->name('seo.index');
        Route::get('/seo/{type}/{key}', [Admin\SeoController::class, 'edit'])->whereIn('type', ['page', 'category'])->name('seo.edit');
        Route::put('/seo/{type}/{key}', [Admin\SeoController::class, 'update'])->whereIn('type', ['page', 'category'])->name('seo.update');

        Route::get('/pengaturan', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
    });
});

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
