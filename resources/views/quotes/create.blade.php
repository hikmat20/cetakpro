@extends('layouts.app')

@section('title', 'Minta Penawaran — '.config('shop.name'))
@section('description', 'Pesan cetak dalam jumlah besar atau ukuran custom? Kirim kebutuhan Anda, tim kami membalas dengan penawaran harga dalam 1 hari kerja.')

@section('content')
<section class="page-h"><div class="wrap">
@include('partials.crumb', ['items' => [['Beranda', route('home')], ['Minta Penawaran', null]]])
<h1>Minta penawaran</h1><p>Untuk jumlah besar, ukuran custom, atau produk yang belum ada di katalog. Tim kami membalas dalam 1 hari kerja lewat WhatsApp atau email.</p>
</div></section>
<section class="sec" style="padding:26px 0 57px"><div class="wrap"><div style="max-width:520px">
@if (session('quote_number'))
<div class="box" role="status"><h2 style="font-size:18.5px;font-weight:700">Permintaan terkirim</h2>
<p style="font-size:13px;line-height:1.6">Nomor permintaan Anda <b class="mono">{{ session('quote_number') }}</b>. Kami akan menghubungi Anda lewat WhatsApp atau email dalam 1 hari kerja.</p>
<a class="btn btn-line" href="{{ route('products.index') }}">Lihat produk lain</a></div>
@else
@if ($product)<div class="note" style="margin-bottom:12px"><span>Untuk produk <b>{{ $product->name }}</b>.</span></div>@endif
@include('quotes._form', ['product' => $product])
@endif
</div></div></section>
@endsection
