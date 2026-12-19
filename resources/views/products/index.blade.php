@extends('layouts.app')

@php $seo = $current ? \App\Support\Seo::page('category', $current) : \App\Support\Seo::page('page', \App\Models\SeoPage::find('products'), 'products'); @endphp
@section('title', $search !== '' ? 'Hasil untuk "'.$search.'" — '.config('shop.name') : $seo['title'])
@section('description', $seo['description'])
@section('canonical', $seo['url'])


@section('content')
@php
    // Batas atas slider seperti mockup (Rp 250.000); posisi paling kanan berarti tanpa batas.
    $priceCap = 250000;
    $rangeLabel = ! $min && $max === null
        ? 'Semua harga'
        : \App\Support\Format::rupiah($min ?? 0).' – '.($max === null ? 'tanpa batas' : \App\Support\Format::rupiah($max));
    $keep = fn (array $override = []) => array_filter(
        array_merge(['kategori' => $current?->slug, 'q' => $search !== '' ? $search : null, 'urut' => $sort !== 'laris' ? $sort : null, 'min' => $min, 'max' => $max], $override),
        fn ($v) => $v !== null && $v !== ''
    );
@endphp
<section class="page-h"><div class="wrap ph-in"><div class="ph-t">
@include('partials.crumb', ['items' => array_values(array_filter([['Beranda', route('home')], $current ? ['Semua Produk', route('products.index')] : ['Semua Produk', null], $current ? [$current->name, null] : null]))])
<h1>{{ $current ? $current->name : 'Semua produk cetak' }}</h1>
<p>Pilih bahan, ukuran, dan finishing sesuai kebutuhan. Harga adalah harga mulai dari, contoh untuk mockup.</p>
</div><div class="ph-img"><img src="{{ asset('images/produk/p-banner.svg') }}" alt="Gambar promosi" width="400" height="175"></div></div></section>

<section class="sec" style="padding:29px 0 57.5px"><div class="wrap">
<form method="get" action="{{ route('products.index') }}" id="flt">
@if ($current)<input type="hidden" name="kategori" value="{{ $current->slug }}">@endif
@if ($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
<input type="hidden" name="min" value="{{ $min }}">
<input type="hidden" name="max" value="{{ $max }}">
<div class="cols"><div class="main-col" style="flex:1 1 100%">
<div class="fbar" role="group" aria-label="Filter produk"><div class="chips" id="cats">
<a class="cbtn cp @if (! $current) on @endif" href="{{ route('products.index', $keep(['kategori' => null])) }}" @if (! $current) aria-current="true" @endif><span>Semua produk</span><small>{{ $totalAll }}</small></a>
@foreach ($categories as $category)
<a class="cbtn cp @if ($current && $current->id === $category->id) on @endif" href="{{ route('products.index', $keep(['kategori' => $category->slug])) }}" @if ($current && $current->id === $category->id) aria-current="true" @endif><span>{{ $category->name }}</span><small>{{ $category->products_count }}</small></a>
@endforeach
</div></div>

<div class="bar"><div style="font-size:13.5px;color:var(--text)">Menampilkan <b style="color:var(--ink)">{{ $products->total() }}</b> produk</div>
<div class="row" style="align-items:center;gap:8px 14px">
<div class="rng" data-price-range><span class="lbl">Harga</span><div class="rtrack">
<input type="range" id="hmin" data-lo min="0" max="{{ $priceCap }}" step="5000" value="{{ min($min ?? 0, $priceCap) }}" aria-label="Harga minimum">
<input type="range" id="hmax" data-hi min="0" max="{{ $priceCap }}" step="5000" value="{{ $max !== null ? min($max, $priceCap) : $priceCap }}" aria-label="Harga maksimum">
</div><output id="rv" for="hmin hmax">{{ $rangeLabel }}</output></div>
<label for="urut" style="font-size:12.5px;font-weight:500">Urutkan</label>
<select class="sel" id="urut" name="urut" style="width:auto">
<option value="laris" @selected($sort === 'laris')>Terlaris</option>
<option value="murah" @selected($sort === 'murah')>Harga terendah</option>
<option value="mahal" @selected($sort === 'mahal')>Harga tertinggi</option>
</select></div></div>
@if ($search !== '')<div><a class="chip" href="{{ route('products.index', $keep(['q' => null])) }}">Hasil untuk “{{ $search }}” ✕</a></div>@endif

@if ($products->isEmpty())
<div class="empty"><b style="font-size:14.5px">Produk tidak ditemukan</b><span style="color:var(--muted)">Coba ubah kata kunci, kategori, atau rentang harga.</span><a class="btn btn-line btn-sm" href="{{ route('products.index') }}">Atur ulang filter</a></div>
@else
<div class="pgrid" id="plist">@include('partials.product-cards', ['products' => $products])</div>
<div class="sent" id="sent" role="status" aria-live="polite" data-infinite="#plist" data-next="{{ $products->nextPageUrl() }}" data-done="Semua {{ $products->total() }} produk sudah ditampilkan"></div>
@endif
</div></div>
</form>
</div></section>
@endsection
