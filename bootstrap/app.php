<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Berjalan di belakang Cloudflare Tunnel / reverse proxy: percayai header
        // X-Forwarded-* agar URL dan skema HTTPS benar. Port container hanya
        // terbuka di 127.0.0.1, jadi tidak ada request langsung dari internet.
        $middleware->trustProxies(at: '*');

        // Webhook payment gateway dipanggil dari server mereka, bukan dari browser.
        $middleware->validateCsrfTokens(except: ['webhook/*']);
        $middleware->alias(['admin' => \App\Http\Middleware\EnsureAdmin::class]);

        // Catatan kunjungan untuk halaman Monitoring (tab "Catatan sendiri").
        // Global (bukan grup web) agar halaman 404 tanpa route juga tercatat.
        $middleware->append(\App\Http\Middleware\RecordPageView::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // File melebihi post_max_size: PHP membuang seluruh isian form. Kembalikan
        // pengunjung ke halaman sebelumnya dengan pesan yang jelas, bukan error 413.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'File terlalu besar. Maksimal 50 MB.'], 413);
            }

            return back()->withErrors(['file' => 'File terlalu besar. Maksimal 50 MB per unggahan.', 'design' => 'File terlalu besar. Maksimal 50 MB per unggahan.']);
        });
    })->create();
