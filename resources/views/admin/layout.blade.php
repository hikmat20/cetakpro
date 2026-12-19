@php
    $user = auth()->user();
    $owner = $user->isOwner();
    $nav = array_filter([
        ['admin.dashboard', 'Dashboard', 'M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z', true, 'admin.dashboard'],
        ['admin.orders.index', 'Pesanan', 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01', true, 'admin.orders.*'],
        ['admin.quotes.index', 'Penawaran', 'M4 4h16v12H5.2L4 17.2zM8 9h8M8 12h5', true, 'admin.quotes.*'],
        ['admin.customers.index', 'Pelanggan', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8', true, 'admin.customers.*'],
        ['admin.reports.index', 'Laporan', 'M3 3v18h18M7 15l4-4 3 3 5-6', $owner, 'admin.reports.*'],
        ['admin.monitoring.index', 'Monitoring', 'M22 12h-4l-3 9L9 3l-3 9H2', $owner, 'admin.monitoring.*'],
        ['admin.products.index', 'Produk', 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8', $owner, 'admin.products.*'],
        ['admin.categories.edit', 'Kategori & Opsi', 'M20 12l-8 8-9-9V3h8zM7.5 7.5h.01', $owner, 'admin.categories.*'],
        ['admin.menu.index', 'Menu Navbar', 'M4 6h16M4 12h10M4 18h16', $owner, 'admin.menu.*'],
        ['admin.promos.index', 'Kode Promo', 'M20 12v9H4v-9M2 7h20v5H2zM12 22V7', $owner, 'admin.promos.*'],
        ['admin.pages.index', 'Halaman Info', 'M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM14 3v6h6M8 13h8M8 17h5', $owner, 'admin.pages.*'],
        ['admin.seo.index', 'SEO', 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4.3-4.3M8 11l2 2 4-4', $owner, 'admin.seo.*'],
        ['admin.settings.edit', 'Pengaturan', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 0 0-2-1.2L14 3h-4l-.5 2.6a7 7 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6A7 7 0 0 0 5 12a7 7 0 0 0 .1 1.2l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 2 1.2L10 21h4l.5-2.6a7 7 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z', $owner, 'admin.settings.*'],
    ], fn ($n) => $n[3]);
    $needAction = \App\Models\Order::whereIn('status', ['paid', 'design_check', 'production', 'packing'])->count();
    $newQuotes = \App\Models\QuoteRequest::where('status', 'new')->count();
@endphp
<!DOCTYPE html>
<html lang="id" @if (in_array($user->theme, ['light', 'dark'], true)) data-theme="{{ $user->theme }}" @elseif ($user->theme === null) data-theme="light" @endif>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex,nofollow">
<title>@yield('title') — Admin {{ config('shop.name') }}</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ \App\Support\Asset::url('css/admin.css') }}">
</head>
<body>
<div class="app">
<aside class="side" id="side" aria-label="Menu admin">
<div class="brand"><i>C</i><div>{{ config('shop.name') }}<small>Panel Admin</small></div></div>
<nav>
@foreach ($nav as [$route, $label, $icon, $show, $pattern])
<a class="nav @if (request()->routeIs($pattern)) on @endif" href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>{{ $label }}@if ($route === 'admin.orders.index' && $needAction)<b>{{ $needAction }}</b>@endif @if ($route === 'admin.quotes.index' && $newQuotes)<b>{{ $newQuotes }}</b>@endif</a>
@endforeach
</nav>
<div class="me"><b style="color:#fff">{{ $user->name }}</b><br>{{ $owner ? 'Pemilik' : 'Operator' }} · {{ $user->email }}<br>
<a href="{{ route('home') }}" style="color:#9FB1E0">Lihat toko</a> ·
<form class="inline" method="post" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form></div>
</aside>
<div class="sbg" id="sbg"></div>
<div class="main">
<div class="top"><button class="burger" id="burger" type="button" aria-label="Buka menu"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
<h1 class="grow">@yield('title')</h1>@yield('actions')
<button class="btn sm" id="theme" type="button" aria-label="Ganti tampilan" data-url="{{ route('admin.theme') }}"></button></div>
<main class="page" id="main">
@if ($errors->any())<div class="flash bad" role="alert">{{ $errors->first() }}</div>@endif
@yield('content')
</main>
</div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite">{{ session('toast') }}</div>
<script>
// Pilihan di browser dipakai bila ada, supaya tidak berkedip; akun menyimpan pilihan yang sama.
try { var t = localStorage.getItem('cp-admin-theme'); if (t === 'auto') document.documentElement.removeAttribute('data-theme'); else if (t) document.documentElement.setAttribute('data-theme', t); } catch (e) {}
</script>
<script src="{{ \App\Support\Asset::url('js/admin.js') }}" defer></script>
@stack('scripts')
</body>
</html>
