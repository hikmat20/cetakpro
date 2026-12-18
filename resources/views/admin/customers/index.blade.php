@extends('admin.layout')

@section('title', 'Pelanggan')

@section('content')
<form class="bar" method="get" role="search">
<input class="inp" type="search" name="q" value="{{ $q }}" placeholder="Cari nama, email, atau WhatsApp" aria-label="Cari pelanggan">
<select class="sel" name="urut" aria-label="Urutkan" onchange="this.form.submit()">
@foreach (['baru' => 'Terbaru daftar', 'belanja' => 'Belanja terbanyak', 'pesanan' => 'Pesanan terbanyak'] as $k => $l)<option value="{{ $k }}" @selected($sort === $k)>{{ $l }}</option>@endforeach
</select><button class="btn sm" type="submit">Cari</button>
</form>
<div class="card tw" style="padding:6px"><table class="tbl"><thead><tr><th>Pelanggan</th><th>WhatsApp</th><th>Pesanan lunas</th><th>Total belanja</th><th>Pesanan terakhir</th><th>Daftar</th></tr></thead><tbody>
@forelse ($customers as $c)
<tr class="row" data-href="{{ route('admin.customers.show', $c) }}" tabindex="0">
<td><a href="{{ route('admin.customers.show', $c) }}"><b style="color:var(--ink)">{{ $c->name }}</b></a><br><small class="note">{{ $c->email }}</small></td>
<td>{{ $c->phone ?? '-' }}</td><td>{{ $c->paid_orders_count }}</td><td>@rupiah((int) $c->spent)</td>
<td class="note">{{ $c->last_order_at ? \Illuminate\Support\Carbon::parse($c->last_order_at)->translatedFormat('j M Y') : '-' }}</td>
<td class="note">{{ $c->created_at->translatedFormat('j M Y') }}</td></tr>
@empty
<tr><td colspan="6" class="note">Belum ada pelanggan.</td></tr>
@endforelse
</tbody></table>@include('admin._pager', ['p' => $customers])</div>
@endsection
