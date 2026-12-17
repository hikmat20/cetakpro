@extends('layouts.app')

@section('title', 'Pesanan saya — CetakPro')

@section('content')
<section class="page-h"><div class="wrap">
@include('partials.crumb', ['items' => [['Beranda', route('home')], ['Pesanan saya', null]]])
<h1>Pesanan saya</h1><p>Semua pesanan di akun Anda. Pelacakan produksi dan pengiriman lengkap menyusul di Fase 3.</p>
</div></section>
<section class="sec" style="padding:26px 0 57px"><div class="wrap">
@if ($orders->isEmpty())
<div class="empty"><b style="font-size:18.5px">Belum ada pesanan</b><span style="color:var(--muted)">Pesanan Anda akan muncul di sini setelah checkout.</span><a class="btn btn-blue" href="{{ route('products.index') }}">Belanja Sekarang</a></div>
@else
<div class="olist">
@foreach ($orders as $order)
<a class="orow" href="{{ $order->isPending() ? route('payments.show', $order) : route('orders.show', $order) }}">
<div><span class="mono">#{{ $order->number }}</span><br><small style="color:var(--muted)">{{ $order->created_at->translatedFormat('j M Y') }} · {{ $order->items_count }} item · @rupiah($order->total)</small></div>
@include('orders._status', ['order' => $order])
</a>
@endforeach
</div>
@endif
</div></section>
@endsection
