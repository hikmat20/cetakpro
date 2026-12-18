@extends('admin.layout')

@section('title', 'SEO: '.$page['name'])
@section('actions')<a class="btn sm" href="{{ $page['url'] }}" target="_blank" rel="noopener">Lihat halaman ↗</a><a class="btn sm" href="{{ route('admin.seo.index') }}">← SEO</a>@endsection

@section('content')
@php $auto = $type === 'page' ? \App\Support\Seo::page('page', null, $key) : \App\Support\Seo::page('category', (clone $model)->fill(['meta_title' => null, 'meta_description' => null])); @endphp
<form method="post" action="{{ route('admin.seo.update', [$type, $key]) }}" id="seo-form">
@csrf @method('PUT')
<div class="grid g2">
<section class="card" style="align-self:start"><h2>{{ $page['group'] }} · {{ $page['name'] }}</h2>
<div class="f"><label class="l" for="focus_keyword">Kata kunci utama</label><input class="inp" id="focus_keyword" name="focus_keyword" value="{{ old('focus_keyword', $model->focus_keyword) }}" placeholder="contoh: percetakan online"></div>
<div class="f"><label class="l" for="meta_title">Judul SEO <span class="cnt" data-for="meta_title"></span></label><input class="inp" id="meta_title" name="meta_title" value="{{ old('meta_title', $model->meta_title) }}" placeholder="{{ $auto['title'] }}"></div>
<div class="f"><label class="l" for="meta_description">Meta deskripsi <span class="cnt" data-for="meta_description"></span></label><textarea class="txt" id="meta_description" name="meta_description" rows="4" placeholder="{{ $auto['description'] }}">{{ old('meta_description', $model->meta_description) }}</textarea></div>
@if ($type === 'category')<p class="note">Isi deskripsi kategori (yang tampil di halaman) diubah di <a href="{{ route('admin.categories.edit', $model) }}">Kategori &amp; Opsi</a>.</p>@endif
<button class="btn p" type="submit">Simpan</button>
</section>
<div>@include('admin.seo._panel', ['page' => $page, 'mode' => 'page', 'fallbackTitle' => $auto['title'], 'fallbackDesc' => $auto['description'], 'slug' => $page['slug'], 'baseUrl' => $page['url']])</div>
</div>
</form>
@endsection
