@extends('admin.layout')

@section('title', 'Pesanan')
@section('actions')<a class="btn sm" href="{{ route('admin.orders.export', ['status' => $status]) }}">Ekspor CSV</a>@endsection

@section('content')
@php
    $tabs = ['all' => 'Semua'] + \Illuminate\Support\Arr::only(\App\Models\Order::LABELS, ['pending_payment', 'paid', 'design_check', 'production', 'packing', 'shipped', 'delivered', 'expired', 'cancelled']);
@endphp
<nav class="tabs" aria-label="Filter status">
@foreach ($tabs as $key => $label)
<a class="tab @if ($status === $key) on @endif" href="{{ route('admin.orders.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $q])) }}" @if ($status === $key) aria-current="page" @endif>{{ $label }}<em>{{ $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0) }}</em></a>
@endforeach
</nav>
<form class="bar" method="get" role="search">
@if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
<input class="inp" type="search" name="q" value="{{ $q }}" placeholder="Cari nomor, nama, atau email" aria-label="Cari pesanan"><button class="btn sm" type="submit">Cari</button>
</form>
<div class="card tw" style="padding:6px">@include('admin.orders._table', ['orders' => $orders])@include('admin._pager', ['p' => $orders])</div>
@endsection
