@extends('admin.layout')

@section('title', $page->exists ? 'Ubah: '.$page->title : 'Halaman baru')
@section('actions')@if ($page->exists)<a class="btn sm" href="{{ route('pages.show', $page) }}" target="_blank" rel="noopener">Lihat ↗</a>@endif<a class="btn sm" href="{{ route('admin.pages.index') }}">← Daftar</a>@endsection

@section('content')
@php $v = fn ($f) => old($f, $page->{$f}); @endphp
<form method="post" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" id="seo-form">
@csrf @if ($page->exists) @method('PUT') @endif
<div class="grid g2">
<div style="display:grid;gap:14px;align-content:start">
<section class="card"><h2>Isi halaman</h2>
<div class="f"><label class="l" for="name">Judul</label><input class="inp" id="name" name="title" value="{{ $v('title') }}" required>@error('title')<div class="err">{{ $message }}</div>@enderror</div>
<div class="f"><label class="l" for="description">Isi</label><textarea class="txt mono" id="description" name="body" rows="18" style="font-size:12.5px">{{ $v('body') }}</textarea><div class="note" id="desc-words"></div>
<p class="note">Format: baris kosong untuk paragraf baru, <span class="mono">## Judul bagian</span>, <span class="mono">- butir daftar</span>, <span class="mono">**tebal**</span>, <span class="mono">[teks](https://alamat)</span>.</p></div>
<label class="row2"><span class="sw"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $page->is_active))><i></i></span>Tampil di situs</label>
</section>
<section class="card"><h2>Pengaturan SEO</h2>
<div class="f"><label class="l" for="focus_keyword">Kata kunci utama</label><input class="inp" id="focus_keyword" name="focus_keyword" value="{{ $v('focus_keyword') }}"></div>
<div class="f"><label class="l" for="slug">URL (slug)</label><div class="row2" style="flex-wrap:nowrap"><span class="note mono" style="white-space:nowrap">/halaman/</span><input class="inp mono" id="slug" name="slug" value="{{ $v('slug') }}" placeholder="dibuat dari judul"></div>@error('slug')<div class="err">{{ $message }}</div>@enderror</div>
<div class="f"><label class="l" for="meta_title">Judul SEO <span class="cnt" data-for="meta_title"></span></label><input class="inp" id="meta_title" name="meta_title" value="{{ $v('meta_title') }}"></div>
<div class="f"><label class="l" for="meta_description">Meta deskripsi <span class="cnt" data-for="meta_description"></span></label><textarea class="txt" id="meta_description" name="meta_description" rows="3">{{ $v('meta_description') }}</textarea></div>
</section>
<div class="row2"><button class="btn p" type="submit">Simpan halaman</button></div>
</div>
<div style="align-content:start;display:grid;gap:14px">
@include('admin.seo._panel', ['page' => $seo, 'mode' => 'product', 'suffix' => ' — '.config('shop.name'), 'fallbackDesc' => '', 'contentMin' => 80, 'baseUrl' => url('/halaman').'/'])
</div>
</div>
</form>
@endsection
