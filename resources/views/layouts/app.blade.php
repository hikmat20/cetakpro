<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
@php $seoRobots = request()->routeIs('home', 'products.index', 'products.show', 'pages.show', 'quotes.create') && ! request()->filled('q') ? 'index,follow' : 'noindex,follow'; @endphp
<title>@yield('title', config('shop.name').' — Digital Printing Online')</title>
<meta name="description" content="@yield('description', 'Cetak kartu nama, banner, stiker, kaos, hingga kemasan secara online. Upload desain, bayar, dan lacak pesanan sampai tiba.')">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ \App\Support\Asset::url('css/site.css') }}">
<meta name="robots" content="@yield('robots', $seoRobots)">
<link rel="canonical" href="@yield('canonical', url()->current())">
<meta property="og:site_name" content="{{ config('shop.name') }}">
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:title" content="@yield('title', config('shop.name').' — Digital Printing Online')">
<meta property="og:description" content="@yield('description', 'Cetak kartu nama, banner, stiker, kaos, hingga kemasan secara online.')">
<meta property="og:url" content="@yield('canonical', url()->current())">
@hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
<meta name="twitter:card" content="summary_large_image">
@stack('head')
</head>
<body>
<a class="skip" href="#app">Lewati ke konten</a>

<div id="chrome-top">
<div class="promo">Gratis cek file desain sebelum cetak · Kirim ke seluruh Indonesia</div>
<header class="site-header"><div class="wrap">
<div class="hd">
<a class="logo" href="{{ route('home') }}" aria-label="CetakPro, ke beranda">@include('partials.logo', ['size' => 40])CetakPro</a>
<form class="search" id="hsearch" role="search" action="{{ route('products.index') }}" method="get">
<label class="sr" for="hq">Cari produk cetak</label>
<input id="hq" name="q" type="search" value="{{ request()->routeIs('products.index') ? request('q') : '' }}" placeholder="Cari kartu nama, banner, stiker…" autocomplete="off">
<button class="sbtn" aria-label="Cari">@include('partials.icon', ['name' => 'search', 'size' => 20])</button>
</form>
<div class="acts">
@auth
<div class="um"><a class="acct" id="acct" href="{{ route('orders.index') }}" aria-haspopup="menu" aria-expanded="false"><span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="nm">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</span></a>
<div class="umenu" id="umenu" role="menu" hidden><div class="umh"><b>{{ auth()->user()->name }}</b><span>{{ auth()->user()->email }}</span></div>
<a href="{{ route('orders.index') }}" role="menuitem"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/></svg>Pesanan saya</a>
<a href="{{ route('account.edit') }}" role="menuitem"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Akun saya</a>
@if (auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}" role="menuitem"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>Panel admin</a>@endif
<form method="post" action="{{ route('logout') }}">@csrf<button type="submit" role="menuitem"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>Keluar</button></form></div></div>
@else
<div class="um"><a class="acct guest" id="acct" href="{{ route('login') }}">@include('partials.icon', ['name' => 'user', 'size' => 20])<span class="nm">Masuk</span></a></div>
@endauth
<a class="cartb" href="{{ route('cart.index') }}" aria-label="Keranjang">@include('partials.icon', ['name' => 'cart', 'size' => 22])<span id="cbadge">{{ $cartCount }}</span></a>
<button class="menu-btn" id="mbtn" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="nav">@include('partials.icon', ['name' => 'menu', 'size' => 22])</button>
</div>
</div>
<nav class="nav" id="nav" aria-label="Menu utama">
@foreach ($menuItems as $item)
<a href="{{ $item->href() }}" @class(['on' => $item->isActive(request())]) @if ($item->open_in_new_tab) target="_blank" rel="noopener" @endif>@if ($item->icon)@include('partials.icon', ['name' => $item->icon])@endif{{ $item->label }}</a>
@endforeach
</nav>
</div></header>
</div>

<main id="app" tabindex="-1">
@yield('content')
</main>

<footer><div class="wrap">
<div class="ft">
<div><a class="logo" href="{{ route('home') }}" style="color:#fff">@include('partials.logo', ['size' => 36])CetakPro</a><span style="line-height:1.6;max-width:340px">Layanan digital printing online untuk bisnis, komunitas, dan acara. Nama toko, harga, dan kontak masih contoh.</span></div>
<div><h4>Produk</h4>
<a href="{{ route('products.index', ['kategori' => 'kartu']) }}">Kartu Nama</a>
<a href="{{ route('products.index', ['kategori' => 'banner']) }}">Banner &amp; Spanduk</a>
<a href="{{ route('products.index', ['kategori' => 'stiker']) }}">Stiker &amp; Label</a>
<a href="{{ route('products.index', ['kategori' => 'kemasan']) }}">Kemasan</a></div>
<div><h4>Bantuan</h4>
<a href="{{ route('tracking') }}">Lacak Pesanan</a>
<a href="{{ route('quotes.create') }}">Minta Penawaran</a>
<a href="{{ route('products.index') }}">Panduan Desain</a>
<a href="{{ url('/halaman/syarat-ketentuan') }}">Syarat &amp; Ketentuan</a>
<a href="{{ url('/halaman/kebijakan-privasi') }}">Kebijakan Privasi</a>
<a href="{{ url('/halaman/tentang') }}">Tentang Kami</a></div>
<div><h4>Kontak</h4><span>WhatsApp {{ config('shop.whatsapp') }}</span><span>[EMAIL TOKO]</span><span>[ALAMAT TOKO]</span></div>
</div>
</div><div class="wrap copy">© {{ date('Y') }} {{ config('shop.name') }}. Semua hak dilindungi.</div></footer>

<div id="toast" role="status" aria-live="polite" @if (session('toast')) class="show" @endif>{!! session('toast') !!}</div>

<script src="{{ \App\Support\Asset::url('js/site.js') }}" defer></script>
@stack('scripts')
</body>
</html>
