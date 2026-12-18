@extends('admin.layout')

@section('title', 'Kode Promo')

@section('content')
<section class="card"><h2>Buat kode</h2>
<form class="row2" method="post" action="{{ route('admin.promos.store') }}">@csrf
<div class="f" style="flex:1 1 140px;margin:0"><label class="l" for="code">Kode</label><input class="inp mono" id="code" name="code" value="{{ old('code') }}" placeholder="AKHIRTAHUN" required></div>
<div class="f" style="flex:0 1 100px;margin:0"><label class="l" for="percent">Diskon (%)</label><input class="inp" id="percent" name="percent" type="number" min="1" max="90" value="{{ old('percent', 10) }}" required></div>
<div class="f" style="flex:1 1 140px;margin:0"><label class="l" for="min_subtotal">Minimal belanja (Rp)</label><input class="inp" id="min_subtotal" name="min_subtotal" type="number" min="0" step="1000" value="{{ old('min_subtotal', 0) }}"></div>
<div class="f" style="flex:1 1 140px;margin:0"><label class="l" for="ends_at">Berlaku sampai</label><input class="inp" id="ends_at" name="ends_at" type="date" value="{{ old('ends_at') }}"></div>
<button class="btn p" type="submit" style="align-self:flex-end">Buat</button>
</form></section>
<div class="card tw mt" style="padding:6px"><table class="tbl"><thead><tr><th>Kode</th><th>Diskon</th><th>Min. belanja</th><th>Berlaku sampai</th><th>Dipakai</th><th>Status</th></tr></thead><tbody>
@forelse ($promos as $p)
@php $expired = $p->ends_at && $p->ends_at->endOfDay()->isPast(); @endphp
<tr><td class="mono"><b>{{ $p->code }}</b></td><td>{{ $p->percent }}%</td><td>{{ $p->min_subtotal ? \App\Support\Format::rupiah($p->min_subtotal) : '-' }}</td>
<td>{{ $p->ends_at?->translatedFormat('j M Y') ?? 'Tanpa batas' }}@if ($expired) <span class="st bad">Lewat</span>@endif</td><td>{{ $p->used_count }}x</td>
<td><form method="post" action="{{ route('admin.promos.toggle', $p) }}">@csrf<button class="st {{ $p->is_active ? 'ok' : 'bad' }}" type="submit" style="border:0">{{ $p->is_active ? 'Aktif' : 'Nonaktif' }}</button></form></td></tr>
@empty
<tr><td colspan="6" class="note">Belum ada kode promo.</td></tr>
@endforelse
</tbody></table></div>
@endsection
