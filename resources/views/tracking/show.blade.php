@extends('layouts.app')

@section('title', 'Pesanan '.$order->number.' — '.config('shop.name'))

@section('content')
<section class="page-h"><div class="wrap">
@include('partials.crumb', ['items' => [['Beranda', route('home')], ['Lacak Pesanan', route('tracking')], ['#'.$order->number, null]]])
<h1>Pesanan #{{ $order->number }}</h1><p>Dibuat {{ $order->created_at->translatedFormat('j F Y') }} · {{ $order->items->count() }} produk</p>
</div></section>
<section class="sec" style="padding:26px 0 57px"><div class="wrap" style="max-width:760px">
<div class="box">
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;align-items:center"><h2 style="font-size:18.5px;font-weight:700">Status</h2>@include('orders._status', ['order' => $order])</div>
@include('partials.order-stages', ['order' => $order])
@if ($order->tracking_number)
<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;background:#E8EEFC;border-radius:10px;padding:10px 12px"><span><small style="color:var(--muted);display:block">{{ $order->courier_label }} · nomor resi</small><b class="mono" style="font-size:15px">{{ $order->tracking_number }}</b></span><button type="button" class="btn btn-line btn-sm" data-copy="{{ $order->tracking_number }}">Salin</button></div>
@endif
<ol class="tl">
@foreach ($order->logs->reverse() as $log)
<li class="done @if ($loop->last) last @endif"><div class="dot"><i style="color:#fff">✓</i>@unless ($loop->last)<s></s>@endunless</div><div class="tx"><b>{{ $log->title }}</b>@if ($log->note && ! str_contains($log->title, 'revisi'))<small>{{ $log->note }}</small>@endif<em>{{ $log->created_at->translatedFormat('j M Y · H.i') }}</em></div></li>
@endforeach
</ol>
<p style="font-size:12px;color:var(--muted)">Detail produk, alamat, dan unggah file revisi ada di akun Anda. <a href="{{ route('login') }}">Masuk</a> atau <a href="{{ route('password.request') }}">buat kata sandi</a> bila belum pernah.</p>
</div>
</div></section>
@endsection
