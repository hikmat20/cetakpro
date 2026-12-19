<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pesanan yang belum dibayar sampai batas waktunya ditandai kedaluwarsa.
Schedule::command('orders:expire')->everyFiveMinutes();

// Catatan kunjungan lama dihapus tiap malam.
Schedule::command('traffic:prune')->dailyAt('02:15');

// Detak scheduler: halaman Monitoring memakai ini untuk tahu scheduler masih jalan.
Schedule::call(fn () => Cache::forever('monitor:scheduler', now()->toIso8601String()))->everyMinute()->name('monitor-heartbeat');
