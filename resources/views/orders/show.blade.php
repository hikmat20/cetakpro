@extends('layouts.app')

@section('title', 'Pesanan '.$order->number.' — CetakPro')

@section('content')
<section class="page-h"><div class="wrap">
@include('partials.crumb', ['items' => [['Beranda', route('home')], ['Pesanan saya', route('orders.index')], ['#'.$order->number, null]]])
<h1>Pesanan #{{ $order->number }}</h1><p>Dibuat {{ $order->created_at->translatedFormat('j F Y, H.i') }}</p>
</div></section>
<section class="sec" style="padding:26px 0 57px"><div class="wrap"><div class="co-main">
<div class="co-l">
<section class="box"><div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;align-items:center"><h2 style="font-size:18.5px;font-weight:700">Status</h2>@include('orders._status', ['order' => $order])</div>
<ol class="tl">
@foreach ($order->logs as $log)
<li class="done @if ($loop->last) last @endif"><div class="dot"><i style="color:#fff">✓</i>@unless ($loop->last)<s></s>@endunless</div><div class="tx"><b>{{ $log->title }}</b>@if ($log->note)<small>{{ $log->note }}</small>@endif<em>{{ $log->created_at->translatedFormat('j M Y · H.i') }}</em></div></li>
@endforeach
</ol>
@if ($order->isPending())<a class="btn btn-blue" href="{{ route('payments.show', $order) }}">Bayar Sekarang</a>@endif
</section>
<section class="box"><h2 style="font-size:18.5px;font-weight:700">Produk</h2>
<div style="display:flex;flex-direction:column;gap:13px">
@foreach ($order->items as $item)
<div class="it"><img src="{{ $item->imageUrl() }}" alt="{{ $item->name }}"><div><b>{{ $item->name }}</b><small>{{ $item->spec }}</small>@if ($item->design_file_name)<small>File: {{ $item->design_file_name }}</small>@endif</div><strong>@rupiah($item->price)</strong></div>
@endforeach
</div></section>
</div>
<aside class="sum"><h2>Pengiriman &amp; biaya</h2>
<div class="ln"><span>Penerima</span><b>{{ $order->recipient_name }}</b></div>
<div class="ln"><span>No. HP</span><b>{{ $order->recipient_phone }}</b></div>
<div style="font-size:12.5px;line-height:1.6;color:var(--text)">{{ $order->fullAddress() }}</div>
<div style="display:flex;flex-direction:column;gap:8px;border-top:1px solid var(--line);padding-top:14.5px">
<div class="ln"><span>Subtotal</span><b>@rupiah($order->subtotal)</b></div>
@if ($order->discount)<div class="ln"><span>Diskon {{ $order->promo_code }}</span><b style="color:#1B6B3A">− @rupiah($order->discount)</b></div>@endif
<div class="ln"><span>Ongkos kirim ({{ $order->courier_label }})</span><b>@rupiah($order->shipping_cost)</b></div>
<div class="ln"><span>Biaya layanan</span><b>@rupiah($order->service_fee)</b></div>
</div>
<div class="tot"><span>Total</span><b>@rupiah($order->total)</b></div>
</aside>
</div></div></section>
@endsection
