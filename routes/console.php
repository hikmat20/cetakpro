<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pesanan yang belum dibayar sampai batas waktunya ditandai kedaluwarsa.
Schedule::command('orders:expire')->everyFiveMinutes();
