<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** admin: owner atau operator. admin:owner: hanya pemilik (produk, kategori, menu, promo, pengaturan). */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next, ?string $level = null): Response
    {
        $user = $request->user();

        abort_unless($user && $user->isAdmin(), 403);
        abort_if($level === 'owner' && ! $user->isOwner(), 403, 'Halaman ini khusus pemilik toko.');

        return $next($request);
    }
}
