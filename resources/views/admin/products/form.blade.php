@extends('admin.layout')

@section('title', $product->exists ? 'Ubah: '.$product->name : 'Tambah produk')
@section('actions')@if ($product->exists)<a class="btn sm" href="{{ route('products.show', $product) }}" target="_blank" rel="noopener">Lihat di toko ↗</a>@endif<a class="btn sm" href="{{ route('admin.products.index') }}">← Daftar</a>@endsection

@section('content')
@php $v = fn ($f) => old($f, $product->{$f}); @endphp
<form method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" id="seo-form">
@csrf @if ($product->exists) @method('PUT') @endif
<div class="grid g2">
<div style="display:grid;gap:14px;align-content:start">
<section class="card"><h2>Produk</h2>
<div class="f"><label class="l" for="name">Nama produk</label><input class="inp" id="name" name="name" value="{{ $v('name') }}" required>@error('name')<div class="err">{{ $message }}</div>@enderror</div>
<div class="fg">
<div class="f"><label class="l" for="category_id">Kategori</label><select class="sel" id="category_id" name="category_id">@foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) $v('category_id') === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
<div class="f"><label class="l" for="price">Harga dasar (Rp)</label><input class="inp" id="price" name="price" type="number" min="500" step="500" value="{{ $v('price') }}" required>@error('price')<div class="err">{{ $message }}</div>@enderror</div>
<div class="f"><label class="l" for="spec">Spesifikasi singkat</label><input class="inp" id="spec" name="spec" value="{{ $v('spec') }}" placeholder="Art Carton 260 gsm, 2 sisi"></div>
<div class="f"><label class="l" for="size">Ukuran</label><input class="inp" id="size" name="size" value="{{ $v('size') }}" placeholder="9 x 5,5 cm"></div>
<div class="f"><label class="l" for="tag">Label</label><input class="inp" id="tag" name="tag" value="{{ $v('tag') }}" placeholder="Terlaris, Baru, Promo"></div>
<div class="f"><label class="l" for="sort_order">Urutan</label><input class="inp" id="sort_order" name="sort_order" type="number" value="{{ $v('sort_order') ?? 0 }}"></div>
</div>
<div class="f"><label class="l" for="description">Deskripsi produk (tampil di halaman produk)</label><textarea class="txt" id="description" name="description" rows="7" placeholder="Jelaskan kegunaan, bahan, dan keunggulan. Pisahkan paragraf dengan baris kosong.">{{ $v('description') }}</textarea><div class="note" id="desc-words"></div>@error('description')<div class="err">{{ $message }}</div>@enderror</div>
<div class="row2"><label class="row2"><span class="sw"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))><i></i></span>Tampil di toko</label>
<label class="row2"><span class="sw"><input type="checkbox" name="is_bestseller" value="1" @checked(old('is_bestseller', $product->is_bestseller))><i></i></span>Masuk "Terlaris" di beranda</label></div>
</section>

<section class="card"><h2>Gambar</h2>
<div class="row2" style="align-items:flex-start">@if ($product->image)<img src="{{ $product->imageUrl() }}" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:10px">@endif
<div style="flex:1;min-width:200px"><div class="f"><label class="l" for="image">{{ $product->image ? 'Ganti gambar' : 'Unggah gambar' }} (JPG, PNG, WebP, maks 2 MB)</label><input class="inp" id="image" name="image" type="file" accept="image/*" @if (! $product->exists) required @endif>@error('image')<div class="err">{{ $message }}</div>@enderror</div>
<div class="f"><label class="l" for="image_alt">Teks alt gambar</label><input class="inp" id="image_alt" name="image_alt" value="{{ $v('image_alt') }}" placeholder="Kosongkan untuk memakai nama produk"></div></div></div>
</section>

<section class="card"><h2>Pengaturan SEO</h2>
<div class="f"><label class="l" for="focus_keyword">Kata kunci utama</label><input class="inp" id="focus_keyword" name="focus_keyword" value="{{ $v('focus_keyword') }}" placeholder="cetak kartu nama premium"></div>
<div class="f"><label class="l" for="slug">URL (slug)</label><div class="row2" style="flex-wrap:nowrap"><span class="note mono" style="white-space:nowrap">/produk/</span><input class="inp mono" id="slug" name="slug" value="{{ $v('slug') }}" placeholder="dibuat dari nama"></div>@error('slug')<div class="err">{{ $message }}</div>@enderror</div>
<div class="f"><label class="l" for="meta_title">Judul SEO <span class="cnt" data-for="meta_title"></span></label><input class="inp" id="meta_title" name="meta_title" value="{{ $v('meta_title') }}" placeholder="{{ ($product->name ?: 'Nama produk').' — '.config('shop.name') }}"></div>
<div class="f"><label class="l" for="meta_description">Meta deskripsi <span class="cnt" data-for="meta_description"></span></label><textarea class="txt" id="meta_description" name="meta_description" rows="3" placeholder="Ringkasan 120–160 karakter yang muncul di hasil pencarian Google">{{ $v('meta_description') }}</textarea></div>
</section>
<div class="row2"><button class="btn p" type="submit">Simpan produk</button></div>
</div>

<div style="align-content:start;display:grid;gap:14px">
@include('admin.seo._panel', ['page' => $seo, 'mode' => 'product', 'suffix' => ' — '.config('shop.name'), 'fallbackDesc' => $product->category?->options['description'] ?? '', 'contentMin' => 80, 'baseUrl' => url('/produk').'/'])
</div>
</div>
</form>
@endsection
