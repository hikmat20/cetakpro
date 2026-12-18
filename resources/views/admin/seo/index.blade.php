@extends('admin.layout')

@section('title', 'SEO')
@section('actions')<a class="btn sm" href="{{ url('/sitemap.xml') }}" target="_blank" rel="noopener">Sitemap ↗</a>@endsection

@section('content')
@php
    $tone = fn ($s) => $s >= 80 ? 'ok' : ($s >= 50 ? 'warn' : 'bad');
    $grades = ['all' => 'Semua', 'bad' => 'Perlu perbaikan', 'warn' => 'Cukup', 'ok' => 'Baik'];
    $types = ['all' => 'Semua jenis', 'page' => 'Halaman', 'info' => 'Info', 'category' => 'Kategori', 'product' => 'Produk'];
@endphp
<div class="grid g4">
<div class="card kpi"><small>Skor rata-rata</small><b><span class="seo-score {{ $tone($average) }}">{{ $average }}</span></b><span class="note">{{ $total }} halaman publik</span></div>
<div class="card kpi"><small>Baik (80+)</small><b class="up">{{ $counts['ok'] ?? 0 }}</b><span class="note">siap diindeks</span></div>
<div class="card kpi"><small>Cukup (50–79)</small><b style="color:var(--warn)">{{ $counts['warn'] ?? 0 }}</b><span class="note">bisa ditingkatkan</span></div>
<div class="card kpi"><small>Perlu perbaikan</small><b class="down">{{ $counts['bad'] ?? 0 }}</b><span class="note">di bawah 50</span></div>
</div>

<div class="grid g2e mt">
<section class="card"><h2>Pemeriksaan situs</h2><ul class="seo-list">
@foreach ($site as $c)
<li class="{{ $c['status'] }}"><i aria-hidden="true"></i><div><b>{{ $c['label'] }}</b>@if ($c['hint'])<small>{{ $c['hint'] }}</small>@endif</div></li>
@endforeach
</ul></section>
<section class="card"><h2>Masalah paling sering</h2>
@forelse ($issues as $label => $n)
<div class="row2 sp-b" style="padding:7px 0;border-bottom:1px solid var(--line)"><span>{{ $label }}</span><span class="st wait">{{ $n }} halaman</span></div>
@empty
<p class="note">Tidak ada masalah. Semua checklist lolos.</p>
@endforelse
<p class="note mt">Mulai dari halaman dengan skor terendah. Daftar di bawah sudah diurutkan dari yang paling perlu diperbaiki.</p>
</section>
</div>

<nav class="tabs mt" aria-label="Filter nilai">
@foreach ($grades as $k => $l)<a class="tab @if ($filter === $k) on @endif" href="{{ route('admin.seo.index', array_filter(['nilai' => $k === 'all' ? null : $k, 'jenis' => $group === 'all' ? null : $group])) }}">{{ $l }}<em>{{ $k === 'all' ? $total : ($counts[$k] ?? 0) }}</em></a>@endforeach
@foreach ($types as $k => $l)<a class="tab @if ($group === $k) on @endif" href="{{ route('admin.seo.index', array_filter(['jenis' => $k === 'all' ? null : $k, 'nilai' => $filter === 'all' ? null : $filter])) }}">{{ $l }}</a>@endforeach
</nav>

<div class="card tw" style="padding:6px"><table class="tbl"><thead><tr><th>Skor</th><th>Halaman</th><th>Judul di Google</th><th>Checklist</th><th></th></tr></thead><tbody>
@forelse ($list as $p)
@php $fails = collect($p['checks'])->where('status', '!=', 'ok'); @endphp
<tr class="row" data-href="{{ $p['edit'] }}" tabindex="0">
<td><span class="seo-score {{ $p['grade'] }}">{{ $p['score'] }}</span></td>
<td><b style="color:var(--ink)">{{ $p['name'] }}</b><br><small class="note">{{ $p['group'] }} · {{ parse_url($p['url'], PHP_URL_PATH) ?: '/' }}{{ parse_url($p['url'], PHP_URL_QUERY) ? '?'.parse_url($p['url'], PHP_URL_QUERY) : '' }}</small></td>
<td style="max-width:320px">{{ \Illuminate\Support\Str::limit($p['title'], 70) }}</td>
<td><div class="dots" aria-label="{{ count($p['checks']) - $fails->count() }} dari {{ count($p['checks']) }} lolos">@foreach ($p['checks'] as $c)<i class="{{ $c['status'] }}" title="{{ $c['label'] }}"></i>@endforeach</div>
@if ($fails->isNotEmpty())<small class="note">{{ $fails->first()['label'] }}@if ($fails->count() > 1) +{{ $fails->count() - 1 }}@endif</small>@endif</td>
<td><a class="btn sm" href="{{ $p['edit'] }}">Perbaiki</a></td>
</tr>
@empty
<tr><td colspan="5" class="note">Tidak ada halaman untuk filter ini.</td></tr>
@endforelse
</tbody></table></div>
@endsection
