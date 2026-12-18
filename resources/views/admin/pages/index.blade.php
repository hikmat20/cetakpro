@extends('admin.layout')

@section('title', 'Halaman Info')
@section('actions')<a class="btn p sm" href="{{ route('admin.pages.create') }}">+ Halaman baru</a>@endsection

@section('content')
<div class="card tw" style="padding:6px"><table class="tbl"><thead><tr><th>Judul</th><th>Alamat</th><th>SEO</th><th>Status</th><th>Diperbarui</th><th></th></tr></thead><tbody>
@forelse ($pages as $p)
<tr><td><b style="color:var(--ink)">{{ $p->title }}</b></td><td class="mono">/halaman/{{ $p->slug }}</td>
<td>@if (isset($scores[$p->id]))@php $sc = $scores[$p->id]; @endphp<span class="seo-score sm {{ $sc >= 80 ? 'ok' : ($sc >= 50 ? 'warn' : 'bad') }}">{{ $sc }}</span>@else<span class="note">-</span>@endif</td>
<td><span class="st {{ $p->is_active ? 'ok' : 'bad' }}">{{ $p->is_active ? 'Tampil' : 'Disembunyikan' }}</span></td>
<td class="note">{{ $p->updated_at->translatedFormat('j M Y') }}</td>
<td><a class="btn sm" href="{{ route('admin.pages.edit', $p) }}">Ubah</a></td></tr>
@empty
<tr><td colspan="6" class="note">Belum ada halaman.</td></tr>
@endforelse
</tbody></table></div>
<p class="note mt">Isi awal Syarat &amp; Ketentuan dan Kebijakan Privasi masih template. Sesuaikan dan periksakan ke ahli hukum sebelum toko dibuka.</p>
@endsection
