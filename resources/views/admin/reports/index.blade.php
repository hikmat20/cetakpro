@extends('admin.layout')

@section('title', 'Laporan')
@section('actions')<a class="btn sm" href="{{ route('admin.reports.export', ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()]) }}">Ekspor CSV</a>@endsection

@section('content')
@php
    $s = $summary;
    $maxDay = max(1, $daily->max('revenue'));
    $maxProd = max(1, (int) $products->max('revenue'));
@endphp
<form class="bar" method="get">
<label class="sr" for="dari">Dari</label><input class="inp" id="dari" type="date" name="dari" value="{{ $from->toDateString() }}" style="max-width:170px">
<span class="note">sampai</span>
<label class="sr" for="sampai">Sampai</label><input class="inp" id="sampai" type="date" name="sampai" value="{{ $to->toDateString() }}" style="max-width:170px">
<button class="btn sm p" type="submit">Tampilkan</button>
</form>
<nav class="tabs" aria-label="Periode cepat">
@foreach ($presets as $label => [$a, $b])
@php $on = $a->toDateString() === $from->toDateString() && $b->toDateString() === $to->toDateString(); @endphp
<a class="tab @if ($on) on @endif" href="{{ route('admin.reports.index', ['dari' => $a->toDateString(), 'sampai' => $b->toDateString()]) }}">{{ $label }}</a>
@endforeach
</nav>

<div class="grid g4">
<div class="card kpi"><small>Omzet</small><b>@rupiah($s['revenue'])</b><span class="note">{{ $from->translatedFormat('j M') }} – {{ $to->translatedFormat('j M Y') }}</span></div>
<div class="card kpi"><small>Pesanan lunas</small><b>{{ $s['orders'] }}</b><span class="note">{{ $s['customers'] }} pelanggan</span></div>
<div class="card kpi"><small>Rata-rata per pesanan</small><b>@rupiah($s['average'])</b><span class="note">&nbsp;</span></div>
<div class="card kpi"><small>Dibatalkan</small><b>{{ $s['cancelled'] }}</b>@if ($s['refundPending'])<a class="down" href="{{ route('admin.orders.index', ['status' => 'cancelled']) }}">{{ $s['refundPending'] }} menunggu refund</a>@else<span class="note">tidak ada refund tertunda</span>@endif</div>
</div>

<div class="grid g2 mt">
<section class="card"><h2>Omzet harian</h2>
@if ($daily->count() <= 62)
<div class="chart" role="img" aria-label="Grafik omzet harian" style="gap:3px">
@foreach ($daily as $d)<div title="{{ $d['date']->translatedFormat('j M') }}: {{ \App\Support\Format::rupiah($d['revenue']) }}"><span style="height:{{ max(1, round($d['revenue'] / $maxDay * 100)) }}%"></span>@if ($daily->count() <= 14 || $d['date']->day === 1 || $loop->first){{ $d['date']->translatedFormat($daily->count() <= 14 ? 'D' : 'j/n') }}@endif</div>@endforeach
</div>
@else
<p class="note">Rentang lebih dari 62 hari. Lihat rincian di ekspor CSV.</p>
@endif
</section>
<section class="card"><h2>Rincian</h2>
<div class="row2 sp-b"><span>Penjualan produk</span><span>@rupiah($s['subtotal'])</span></div>
<div class="row2 sp-b"><span>Diskon promo</span><span>− @rupiah($s['discount'])</span></div>
<div class="row2 sp-b"><span>Ongkos kirim (diteruskan ke kurir)</span><span>@rupiah($s['shipping'])</span></div>
<div class="row2 sp-b"><span>Biaya layanan</span><span>@rupiah($s['fees'])</span></div>
<div class="row2 sp-b mt"><b style="color:var(--ink)">Total diterima</b><b style="color:var(--ink)">@rupiah($s['revenue'])</b></div>
<p class="note mt">Belum dikurangi biaya payment gateway dan biaya produksi.</p>
</section></div>

<div class="grid g2 mt">
<section class="card"><h2>Produk terlaris</h2>
@forelse ($products as $p)
<div style="padding:6px 0"><div class="row2 sp-b"><span>{{ $p->name }} <span class="note">· {{ $p->qty }}x</span></span><b style="color:var(--ink)">@rupiah((int) $p->revenue)</b></div>
<div style="height:6px;border-radius:4px;background:var(--line);margin-top:4px"><div style="height:100%;border-radius:4px;background:var(--blue);width:{{ round($p->revenue / $maxProd * 100) }}%"></div></div></div>
@empty
<p class="note">Belum ada penjualan di periode ini.</p>
@endforelse
</section>
<div style="display:grid;gap:14px;align-content:start">
<section class="card"><h2>Per kategori</h2>
@forelse ($categories as $c)<div class="row2 sp-b" style="padding:6px 0;border-bottom:1px solid var(--line)"><span>{{ $c->name }} <span class="note">· {{ $c->qty }} item</span></span><span>@rupiah((int) $c->revenue)</span></div>@empty<p class="note">-</p>@endforelse
</section>
<section class="card"><h2>Per kurir</h2>
@forelse ($couriers as $c)<div class="row2 sp-b" style="padding:6px 0;border-bottom:1px solid var(--line)"><span>{{ $c->courier_label }} <span class="note">· {{ $c->n }} paket</span></span><span>@rupiah((int) $c->cost)</span></div>@empty<p class="note">-</p>@endforelse
</section></div></div>
@endsection
