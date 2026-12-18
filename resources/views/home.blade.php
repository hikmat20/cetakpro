@extends('layouts.app')

@php $seo = \App\Support\Seo::page('page', \App\Models\SeoPage::find('home'), 'home'); @endphp
@section('title', $seo['title'])
@section('description', $seo['description'])
@section('canonical', route('home'))

@section('content')
<section class="hero"><div class="wrap hero-in">
<div class="hero-t"><span class="eyebrow">Digital printing online</span>
<h1 class="big">Cetak apa saja, <em>selesai lebih cepat.</em></h1>
<p class="lead">Kartu nama, banner, stiker, kaos, hingga kemasan. Upload desain, pilih bahan, bayar, lalu pantau pesanan sampai tiba di tangan Anda.</p>
<div class="row"><a class="btn btn-blue" href="{{ route('products.index') }}">Belanja Sekarang @include('partials.icon', ['name' => 'arrow', 'size' => 18])</a><a class="btn btn-soft" href="{{ route('tracking') }}">Lacak Pesanan</a></div>
<div class="checks"><span>@include('partials.check')Cek file gratis</span><span>@include('partials.check')Produksi 1–3 hari</span><span>@include('partials.check')Pembayaran aman</span></div></div>
<div class="hero-i"><img src="{{ asset('images/produk/hero.svg') }}" alt="Ilustrasi mesin digital printing dengan hasil cetak berwarna"></div>
</div></section>

<section style="padding:0 0 26px"><div class="wrap pks">
@foreach ([['01', 'Cetak kilat', 'Produksi mulai 1 hari kerja untuk produk standar.'], ['02', 'Warna akurat', 'Profil warna dikalibrasi agar hasil mendekati proof.'], ['03', 'Cek desain gratis', 'Tim kami memeriksa file Anda sebelum naik cetak.'], ['04', 'Kirim ke seluruh Indonesia', 'Pilih kurir dan pantau lewat halaman lacak pesanan.']] as [$no, $title, $text])
<div class="pk"><i>{{ $no }}</i><div><b>{{ $title }}</b><span>{{ $text }}</span></div></div>
@endforeach
</div></section>

@if ($flashDeals->isNotEmpty())
<section class="sec dark" style="padding:32px 0"><div class="wrap">
<div class="sec-h"><div><h2 style="display:flex;align-items:center;gap:8px"><svg width="26" height="26" viewBox="0 0 24 24" fill="#FFC93C" stroke="#FFC93C" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true" style="flex:none"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg>Flash Deal</h2><p style="color:#C9D6F5">Harga spesial dalam waktu terbatas.</p></div>
<span class="fd-t">@include('partials.icon', ['name' => 'clock', 'size' => 16])Berakhir dalam <b class="cd" id="fd" style="font-size:15px"></b></span></div>
<div class="fd-wrap"><div class="fd-sw">
<button type="button" class="fd-ar pv" id="fdp" aria-label="Produk sebelumnya" hidden>‹</button>
<div class="fd-sl" id="fdsl" role="region" aria-label="Slider produk flash deal">
@foreach ($flashDeals as $deal)
@php $product = $deal->product; @endphp
<article class="pc"><a class="pc-img" href="{{ route('products.show', $product) }}"><img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy"><span class="tag">-{{ $deal->discount_percent }}%</span></a>
<div class="pc-b"><a class="pc-n" href="{{ route('products.show', $product) }}">{{ $product->name }}</a><span class="pc-s">{{ $product->spec }}</span>
<div class="pc-f"><span><b class="price">@rupiah($product->discountedPrice($deal->discount_percent))</b><br><s style="font-size:11px;color:var(--muted)">@rupiah($product->price)</s></span><a class="btn btn-red btn-sm" href="{{ route('products.show', $product) }}">Beli</a></div></div></article>
@endforeach
</div>
<button type="button" class="fd-ar nx" id="fdn" aria-label="Produk berikutnya">›</button>
</div>
<a class="fd-bn" href="{{ route('products.index') }}"><span class="eyebrow" style="background:rgba(255,255,255,.2);color:#fff">Promo spesial</span><b>Diskon hingga {{ $flashDeals->max('discount_percent') }}%</b><span>Stok terbatas, hanya sampai tengah malam.</span><span class="btn" style="background:#fff;color:var(--red);margin-top:auto">Lihat Semua Produk</span></a>
</div></div></section>
@endif

<section class="sec" style="padding-top:19px"><div class="wrap">
<div class="sec-h"><div><h2>Belanja per kategori</h2><p>Pilih produk cetak sesuai kebutuhan bisnis dan acara Anda.</p></div><a class="more" href="{{ route('products.index') }}">Lihat semua produk →</a></div>
<div class="grid g2 bento">
@foreach ($tiles as $tile)
<a class="tile ctile" href="{{ route('products.index', ['kategori' => $tile->category->slug]) }}"><img src="{{ $tile->imageUrl() }}" alt="{{ $tile->title }}" loading="lazy"><div><b>{{ $tile->title }}</b><span>Mulai <b style="font-size:11.5px">@rupiah($tile->price_from)</b></span></div></a>
@endforeach
</div></div></section>

<section class="sec tint"><div class="wrap">
<div class="sec-h"><h2>Produk terlaris</h2><a class="more" href="{{ route('products.index') }}">Lihat semua →</a></div>
<div class="grid g2">@include('partials.product-cards', ['products' => $bestsellers])</div>
</div></section>

<section class="sec"><div class="wrap">
<h2 class="h2" style="text-align:center">Pesan dalam 4 langkah</h2>
<p style="margin:6.5px auto 32px;color:var(--text);max-width:620px;text-align:center">Akun Anda dibuat otomatis saat checkout, sehingga seluruh pesanan bisa dilacak kapan saja.</p>
<div class="grid st4">
<div class="step"><i><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><path d="M16.5 14v6M13.5 17h6"/></svg></i><b>Pilih produk</b><span>Tentukan bahan, ukuran, finishing, dan jumlah cetak.</span></div>
<div class="step"><i>@include('partials.icon', ['name' => 'up', 'size' => 24])</i><b>Upload desain</b><span>Unggah file Anda atau minta bantuan tim desain.</span></div>
<div class="step"><i><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/></svg></i><b>Checkout &amp; bayar</b><span>Isi data diri, akun dibuat otomatis, lalu pilih pembayaran.</span></div>
<div class="step"><i>@include('partials.icon', ['name' => 'truck', 'size' => 24])</i><b>Lacak pesanan</b><span>Pantau produksi hingga pengiriman dari akun Anda.</span></div>
</div></div></section>

<section style="padding-bottom:0"><div class="wrap"><div class="cta">
<div style="flex:1 1 380px"><h2>Punya desain sendiri? Upload dan pesan hari ini.</h2><p>Belum punya desain? Tim kami siap membantu menyiapkan file siap cetak.</p></div>
<div class="row"><a class="btn btn-red" href="{{ route('products.index') }}">Mulai Pesan</a><a class="btn" style="background:#fff;color:var(--blue-d)" href="{{ route('products.index', ['kategori' => 'kartu']) }}">Lihat Kartu Nama</a></div>
</div></div></section>
@endsection
