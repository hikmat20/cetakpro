@extends('admin.layout')

@section('title', 'Menu Navbar')

@section('content')
<section class="card"><h2>Pratinjau navbar</h2>
<div class="navprev">@foreach ($items as $m)<span class="@unless ($m->is_active) off @endunless">{{ $m->label }}</span>@endforeach</div>
<p class="note">Nama menu bebas dan terpisah dari nama kategori.</p></section>

<div class="card tw mt" style="padding:6px"><table class="tbl"><thead><tr><th>Urutan</th><th>Label</th><th>Tujuan</th><th>Tampil</th><th></th></tr></thead><tbody>
@foreach ($items as $m)
<tr>
<td style="white-space:nowrap"><form class="inline" method="post" action="{{ route('admin.menu.move', [$m, 'naik']) }}">@csrf<button class="btn sm" type="submit" aria-label="Naikkan {{ $m->label }}" @disabled($loop->first)>↑</button></form>
<form class="inline" method="post" action="{{ route('admin.menu.move', [$m, 'turun']) }}">@csrf<button class="btn sm" type="submit" aria-label="Turunkan {{ $m->label }}" @disabled($loop->last)>↓</button></form></td>
<td colspan="3"><form class="row2" method="post" action="{{ route('admin.menu.update', $m) }}">@csrf @method('PUT')
<input class="inp" name="label" value="{{ $m->label }}" aria-label="Label" style="flex:1 1 130px;width:auto">
<select class="sel" name="type" aria-label="Jenis" style="width:auto"><option value="category" @selected($m->type === 'category')>Kategori</option><option value="url" @selected($m->type === 'url')>Tautan</option></select>
<select class="sel" name="category_id" aria-label="Kategori" style="width:auto"><option value="">Kategori…</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($m->category_id === $c->id)>{{ $c->name }}</option>@endforeach</select>
<input class="inp mono" name="url" value="{{ $m->url }}" placeholder="/produk?promo=1" aria-label="Alamat tautan" style="flex:1 1 130px;width:auto">
<label class="row2"><span class="sw"><input type="checkbox" name="is_active" value="1" @checked($m->is_active)><i></i></span><span class="sr">Tampil</span></label>
<button class="btn sm p" type="submit">Simpan</button></form></td>
<td><form method="post" action="{{ route('admin.menu.destroy', $m) }}" data-confirm="Hapus menu &quot;{{ $m->label }}&quot;?">@csrf @method('DELETE')<button class="btn sm" type="submit">Hapus</button></form></td>
</tr>
@endforeach
</tbody></table></div>

<section class="card mt"><h2>Tambah menu</h2>
<form class="row2" method="post" action="{{ route('admin.menu.store') }}">@csrf
<input class="inp" name="label" placeholder="Label, contoh: Promo" aria-label="Label menu baru" style="flex:1 1 160px;width:auto" required>
<select class="sel" name="type" aria-label="Jenis" style="width:auto"><option value="url">Tautan</option><option value="category">Kategori</option></select>
<select class="sel" name="category_id" aria-label="Kategori" style="width:auto"><option value="">Kategori…</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
<input class="inp mono" name="url" placeholder="/produk?promo=1" aria-label="Alamat tautan" style="flex:1 1 160px;width:auto">
<input type="hidden" name="is_active" value="1">
<button class="btn p sm" type="submit">Tambah</button>
</form></section>
@endsection
