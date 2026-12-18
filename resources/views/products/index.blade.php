@extends('layouts.app')

@php $seo = $current ? \App\Support\Seo::page('category', $current) : \App\Support\Seo::page('page', \App\Models\SeoPage::find('products'), 'products'); @endphp
@section('title', $search !== '' ? 'Hasil untuk "'.$search.'" — '.config('shop.name') : $seo['title'])
@section('description', $seo['description'])
@section('canonical', $seo['url'])


@section('content')
@php
    $keep = fn (array $override = []) => array_filter(
        array_merge(['kategori' => $current?->slug, 'q' => $search !== '' ? $search : null, 'urut' => $sort !== 'laris' ? $sort : null, 'min' => $min, 'max' => $max], $override),
        fn ($v) => $v !== null && $v !== ''
    );
@endphp
<section class="page-h"><div class="wrap">
@include('partials.crumb', ['items' => [['Beranda', route('home')], ['Semua Produk', null]]])
<h1>{{ $current ? $current->name : 'Semua produk cetak' }}</h1>
<p>Pilih bahan, ukuran, dan finishing sesuai kebutuhan. Harga adalah harga mulai dari, contoh untuk mockup.</p>
</div></section>

<section class="sec" style="padding:29px 0 57.5px"><div class="wrap">
<form method="get" action="{{ route('products.index') }}" id="flt">
@if ($current)<input type="hidden" name="kategori" value="{{ $current->slug }}">@endif
@if ($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
<div class="cols">
<aside class="side" aria-label="Filter produk">
<div><h3>Kategori</h3><div id="cats">
<a class="cbtn @if (! $current) on @endif" href="{{ route('products.index', $keep(['kategori' => null])) }}" @if (! $current) aria-current="true" @endif><span>Semua produk</span><small>{{ $totalAll }}</small></a>
@foreach ($categories as $category)
<a class="cbtn @if ($current && $current->id === $category->id) on @endif" href="{{ route('products.index', $keep(['kategori' => $category->slug])) }}" @if ($current && $current->id === $category->id) aria-current="true" @endif><span>{{ $category->name }}</span><small>{{ $category->products_count }}</small></a>
@endforeach
</div></div>
<div><h3>Rentang harga</h3>
<div class="row" style="flex-wrap:nowrap;align-items:center;margin-top:8px">
<label class="sr" for="hmin">Harga minimum</label><input class="inp" id="hmin" name="min" type="number" min="0" step="1000" placeholder="Min" value="{{ $min }}" onchange="this.form.submit()">
<span aria-hidden="true">–</span>
<label class="sr" for="hmax">Harga maksimum</label><input class="inp" id="hmax" name="max" type="number" min="0" step="1000" placeholder="Max" value="{{ $max }}" onchange="this.form.submit()">
</div></div>
</aside>
<div class="main-col">
<div class="bar"><div style="font-size:13.5px;color:var(--text)">Menampilkan <b style="color:var(--ink)">{{ $products->total() }}</b> produk</div>
<div class="row" style="align-items:center;gap:8px"><label for="urut" style="font-size:12.5px;font-weight:500">Urutkan</label>
<select class="sel" id="urut" name="urut" style="width:auto" onchange="this.form.submit()">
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
</div>
</div>
</form>
</div></section>
@endsection
