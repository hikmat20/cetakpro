@extends('admin.layout')

@section('title', 'Kategori & Opsi')
@section('actions')<a class="btn sm" href="{{ route('admin.seo.edit', ['category', $category->slug]) }}">SEO kategori</a>@endsection

@section('content')
@php
    $o = $category->options ?? [];
    $qty = collect($o['quantities'] ?? [])->map(fn ($q) => $q['label'].' | '.rtrim(rtrim(number_format($q['multiplier'], 2, '.', ''), '0'), '.'))->implode("\n");
@endphp
<nav class="tabs" aria-label="Pilih kategori">@foreach ($categories as $c)<a class="tab @if ($c->id === $category->id) on @endif" href="{{ route('admin.categories.edit', $c) }}">{{ $c->name }}</a>@endforeach</nav>
<form method="post" action="{{ route('admin.categories.update', $category) }}">
@csrf @method('PUT')
<div class="grid g2e">
<section class="card"><h2>Umum</h2>
<div class="f"><label class="l" for="name">Nama kategori</label><input class="inp" id="name" name="name" value="{{ old('name', $category->name) }}"></div>
<div class="fg">
<div class="f"><label class="l" for="weight">Berat per produk (gram)</label><input class="inp" id="weight" name="weight" type="number" min="1" value="{{ old('weight', $o['weight'] ?? config('shop.default_weight')) }}"></div>
<div class="f"><label class="l" for="production_days">Lama produksi</label><input class="inp" id="production_days" name="production_days" value="{{ old('production_days', $o['production_days'] ?? '') }}" placeholder="1–2 hari kerja"></div>
</div>
<div class="f"><label class="l" for="description">Deskripsi (tampil di halaman produk)</label><textarea class="txt" id="description" name="description" rows="4">{{ old('description', $o['description'] ?? '') }}</textarea></div>
<div class="f"><label class="l" for="note">Catatan</label><textarea class="txt" id="note" name="note" rows="2">{{ old('note', $o['note'] ?? '') }}</textarea></div>
<p class="note">Berat dipakai menghitung ongkir RajaOngkir.</p>
</section>
<section class="card"><h2>Opsi harga</h2>
<div class="f"><label class="l" for="materials">Bahan, satu per baris</label><textarea class="txt" id="materials" name="materials" rows="4">{{ old('materials', implode("\n", $o['materials'] ?? [])) }}</textarea><p class="note">Baris 2 dan 3 menambah harga 25% dan 55% dari harga dasar. Baris berikutnya tanpa tambahan.</p></div>
<div class="f"><label class="l" for="finishes">Finishing, satu per baris</label><textarea class="txt" id="finishes" name="finishes" rows="4">{{ old('finishes', implode("\n", $o['finishes'] ?? [])) }}</textarea><p class="note">Baris 2 dan 3 menambah 12% dan 40%.</p></div>
<div class="f"><label class="l" for="quantities">Jumlah dan pengali harga: <span class="mono">label | pengali</span></label><textarea class="txt mono" id="quantities" name="quantities" rows="4">{{ old('quantities', $qty) }}</textarea>@error('quantities')<div class="err">{{ $message }}</div>@enderror<p class="note">Contoh: <span class="mono">2 box (200) | 1.8</span>. Harga = harga dasar × pengali, dibulatkan ke Rp 500.</p></div>
</section>
</div>
<div class="row2 mt"><button class="btn p" type="submit">Simpan kategori</button></div>
</form>
@endsection
