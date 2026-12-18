@extends('layouts.app')

@php $seo = \App\Support\Seo::page('info', $page); @endphp
@section('title', $seo['title'])
@section('description', $seo['description'])
@section('canonical', $seo['url'])

@section('content')
<section class="page-h"><div class="wrap">
@include('partials.crumb', ['items' => [['Beranda', route('home')], [$page->title, null]]])
<h1>{{ $page->title }}</h1><p>Diperbarui {{ $page->updated_at->translatedFormat('j F Y') }}</p>
</div></section>
<section class="sec" style="padding:26px 0 57px"><div class="wrap"><article class="prose">{!! $page->html() !!}</article></div></section>
@endsection
