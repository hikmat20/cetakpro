@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
@php
    $delta = $revenueYesterday > 0 ? round(($revenueToday - $revenueYesterday) / $revenueYesterday * 100) : null;
    $max = max(1, $days->max('total'));
@endphp
<div class="grid g4">
<div class="card kpi"><small>Omzet hari ini</small><b>@rupiah($revenueToday)</b>@if ($delta !== null)<span class="{{ $delta >= 0 ? 'up' : 'down' }}">{{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}% dari kemarin</span>@else<span class="note">pesanan lunas hari ini</span>@endif</div>
<div class="card kpi"><small>Pesanan baru hari ini</small><b>{{ $ordersToday }}</b><span class="note">semua status</span></div>
<div class="card kpi"><small>Perlu diproses</small><b>{{ $needAction }}</b><span class="note">dibayar sampai dikemas</span></div>
<div class="card kpi"><small>Menunggu pembayaran</small><b>{{ $pending }}</b><span class="note">kedaluwarsa {{ config('shop.payment_expiry_hours') }} jam</span></div>
</div>

<div class="grid g2 mt">
<div class="card"><h2>Omzet 7 hari terakhir</h2>
<div class="chart" role="img" aria-label="Grafik omzet 7 hari">
@foreach ($days as $d)
<div><small>{{ $d['total'] ? number_format($d['total'] / 1000000, 1, ',', '.').' jt' : '0' }}</small><span style="height:{{ max(2, round($d['total'] / $max * 100)) }}%"></span>{{ $d['label'] }}</div>
@endforeach
</div></div>
<div class="card"><h2>Produk terlaris</h2>
@forelse ($top as $t)
<div class="pc" style="padding:7px 0;border-bottom:1px solid var(--line)"><div class="thumb">{{ mb_substr($t->name, 0, 1) }}</div><div style="flex:1;min-width:0"><b>{{ $t->name }}</b><small>{{ $t->sold }} terjual</small></div></div>
@empty
<p class="note">Belum ada penjualan.</p>
@endforelse
</div></div>

<div class="card mt"><h2>Pesanan terbaru <a class="btn sm" href="{{ route('admin.orders.index') }}">Lihat semua</a></h2>
<div class="tw">@include('admin.orders._table', ['orders' => $latest])</div></div>

@if ($revisions || $pending)
<div class="card mt"><h2>Perlu perhatian</h2><div class="row2">
@if ($revisions)<a class="st bad" href="{{ route('admin.orders.index', ['status' => 'design_check']) }}">{{ $revisions }} desain menunggu revisi pelanggan</a>@endif
@if ($pending)<a class="st wait" href="{{ route('admin.orders.index', ['status' => 'pending_payment']) }}">{{ $pending }} pesanan menunggu pembayaran</a>@endif
</div></div>
@endif
@endsection
