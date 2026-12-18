@extends('admin.layout')

@section('title', 'Penawaran')

@section('content')
<nav class="tabs" aria-label="Filter status">
@foreach (['all' => 'Semua'] + \App\Models\QuoteRequest::STATUSES as $key => $label)
<a class="tab @if ($status === $key) on @endif" href="{{ route('admin.quotes.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $q])) }}">{{ $label }}<em>{{ $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0) }}</em></a>
@endforeach
</nav>
<form class="bar" method="get" role="search">@if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
<input class="inp" type="search" name="q" value="{{ $q }}" placeholder="Cari nomor, nama, email, atau WhatsApp" aria-label="Cari penawaran"><button class="btn sm" type="submit">Cari</button></form>
<div class="card tw" style="padding:6px"><table class="tbl"><thead><tr><th>Nomor</th><th>Pelanggan</th><th>Produk &amp; kebutuhan</th><th>Status</th><th>Masuk</th></tr></thead><tbody>
@forelse ($quotes as $qr)
<tr class="row" data-href="{{ route('admin.quotes.show', $qr) }}" tabindex="0">
<td class="mono"><a href="{{ route('admin.quotes.show', $qr) }}">{{ $qr->number }}</a></td>
<td><b style="color:var(--ink)">{{ $qr->name }}</b><br><small class="note">{{ $qr->whatsapp }}</small></td>
<td style="max-width:360px">{{ $qr->product_name ?? 'Produk custom' }}<br><small class="note">{{ \Illuminate\Support\Str::limit($qr->needs, 80) }}</small></td>
<td><span class="st {{ $qr->tone() }}">{{ $qr->statusLabel() }}</span></td>
<td class="note">{{ $qr->created_at->translatedFormat('j M H.i') }}</td></tr>
@empty
<tr><td colspan="5" class="note">Belum ada permintaan penawaran.</td></tr>
@endforelse
</tbody></table>@include('admin._pager', ['p' => $quotes])</div>
@endsection
