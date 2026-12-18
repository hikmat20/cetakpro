@extends('admin.layout')

@section('title', $customer->name)
@section('actions')<a class="btn sm" href="{{ route('admin.customers.index') }}">← Pelanggan</a>@endsection

@section('content')
@php $wa = $customer->phone ? 'https://wa.me/'.preg_replace('/^0/', '62', preg_replace('/\D/', '', $customer->phone)) : null; @endphp
<div class="grid g4">
<div class="card kpi"><small>Total belanja</small><b>@rupiah($spent)</b><span class="note">pesanan lunas</span></div>
<div class="card kpi"><small>Pesanan lunas</small><b>{{ $paidCount }}</b><span class="note">dari {{ $orders->count() }} pesanan</span></div>
<div class="card kpi"><small>Rata-rata</small><b>@rupiah($paidCount ? intdiv($spent, $paidCount) : 0)</b><span class="note">per pesanan</span></div>
<div class="card kpi"><small>Pelanggan sejak</small><b style="font-size:17px">{{ $customer->created_at->translatedFormat('j M Y') }}</b><span class="note">&nbsp;</span></div>
</div>
<div class="grid g2 mt">
<section class="card"><h2>Riwayat pesanan</h2><div class="tw">@include('admin.orders._table', ['orders' => $orders])</div></section>
<div style="display:grid;gap:14px;align-content:start">
<section class="card"><h2>Kontak</h2><b style="color:var(--ink)">{{ $customer->name }}</b><div class="note">{{ $customer->email }}@if ($customer->phone) · {{ $customer->phone }}@endif</div>
<div class="row2 mt">@if ($wa)<a class="btn p sm" href="{{ $wa }}" target="_blank" rel="noopener">WhatsApp ↗</a>@endif<a class="btn sm" href="mailto:{{ $customer->email }}">Email</a></div></section>
@if ($quotes->isNotEmpty())
<section class="card"><h2>Permintaan penawaran</h2>
@foreach ($quotes as $qr)<div class="row2 sp-b" style="padding:7px 0;border-bottom:1px solid var(--line)"><a class="mono" href="{{ route('admin.quotes.show', $qr) }}">{{ $qr->number }}</a><span class="st {{ $qr->tone() }}">{{ $qr->statusLabel() }}</span></div>@endforeach
</section>
@endif
</div></div>
@endsection
