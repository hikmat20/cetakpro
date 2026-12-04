<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Fase 0: pratinjau mockup
|--------------------------------------------------------------------------
| Mockup statis disajikan dari design/mockup agar bisa ditinjau di server
| staging. Hapus dua route ini saat halaman asli (beranda, produk, dst.)
| mulai dibangun pada Fase 1.
*/
Route::get('/mockup', function () {
    return response(
        File::get(base_path('design/mockup/cetakpro-mockup.html')),
        200,
        ['Content-Type' => 'text/html; charset=UTF-8']
    );
})->name('mockup');

Route::redirect('/', '/mockup');
