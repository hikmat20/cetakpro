@extends('admin.layout')

@section('title', 'Produk')
@section('actions')<a class="btn p sm" href="{{ route('admin.products.create') }}">+ Tambah produk</a>@endsection

@section('content')
<form class="bar" method="get" role="search">
<input class="inp" type="search" name="q" value="{{ $q }}" placeholder="Cari produk" aria-label="Cari produk">
<select class="sel" name="kategori" aria-label="Filter kategori" onchange="this.form.submit()"><option value="">Semua kategori</option>@foreach ($categories as $c)<option value="{{ $c->slug }}" @selected($cat === $c->slug)>{{ $c->name }}</option>@endforeach</select>
<button class="btn sm" type="submit">Cari</button>
</form>
<div class="card tw" style="padding:6px"><table class="tbl"><thead><tr><th>Produk</th><th>Kategori</th><th>Harga dasar</th><th>Label</th><th>SEO</th><th>Tampil</th><th></th></tr></thead><tbody>
@forelse ($products as $p)
<tr>
<td><div class="pc"><img class="prod-img" src="{{ $p->imageUrl() }}" alt="" loading="lazy"><div><b>{{ $p->name }}</b><small>/{{ $p->slug }}</small></div></div></td>
<td>{{ $p->category->name }}</td><td>@rupiah($p->price)</td>
<td>@if ($p->tag)<span class="st info">{{ $p->tag }}</span>@else<span class="note">-</span>@endif</td>
<td>@if (isset($scores[$p->id]))@php $sc = $scores[$p->id]; @endphp<span class="seo-score sm {{ $sc >= 80 ? 'ok' : ($sc >= 50 ? 'warn' : 'bad') }}" title="Skor SEO">{{ $sc }}</span>@else<span class="note" title="Produk tersembunyi tidak diindeks">-</span>@endif</td>
<td><form method="post" action="{{ route('admin.products.toggle', $p) }}">@csrf<button class="st {{ $p->is_active ? 'ok' : 'bad' }}" type="submit" style="border:0" aria-label="{{ $p->is_active ? 'Sembunyikan' : 'Tampilkan' }} {{ $p->name }}">{{ $p->is_active ? 'Tampil' : 'Disembunyikan' }}</button></form></td>
<td><a class="btn sm" href="{{ route('admin.products.edit', $p) }}">Ubah</a></td>
</tr>
@empty
<tr><td colspan="7" class="note">Tidak ada produk.</td></tr>
@endforelse
</tbody></table>@include('admin._pager', ['p' => $products])</div>
@endsection
