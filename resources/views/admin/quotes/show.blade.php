@extends('admin.layout')

@section('title', 'Penawaran '.$quote->number)
@section('actions')<a class="btn sm" href="{{ route('admin.quotes.index') }}">← Daftar</a>@endsection

@section('content')
<div class="grid g2">
<section class="card" style="align-self:start"><h2>Kebutuhan <span class="st {{ $quote->tone() }}">{{ $quote->statusLabel() }}</span></h2>
@if ($quote->product_name)<p><b style="color:var(--ink)">{{ $quote->product_name }}</b>@if ($quote->spec)<br><span class="note">{{ $quote->spec }}</span>@endif</p>@else<p class="note">Produk custom (tidak dari katalog)</p>@endif
<p style="white-space:pre-line;font-size:13px">{{ $quote->needs }}</p>
@if ($quote->file_path)<div class="row2"><span class="art" style="flex:1;height:auto;min-height:48px">{{ $quote->file_name }}</span><a class="btn sm" href="{{ route('admin.quotes.download', $quote) }}">Unduh lampiran</a></div>@endif
<p class="note mt">Masuk {{ $quote->created_at->translatedFormat('j F Y, H.i') }}</p>
</section>
<div style="display:grid;gap:14px;align-content:start">
<section class="card"><h2>Kontak</h2>
<b style="color:var(--ink)">{{ $quote->name }}</b>
<div class="note">{{ $quote->email }} · {{ $quote->whatsapp }}</div>
<div class="row2 mt"><a class="btn p sm" href="{{ $quote->whatsappUrl() }}" target="_blank" rel="noopener">Balas lewat WhatsApp ↗</a><a class="btn sm" href="mailto:{{ $quote->email }}?subject={{ rawurlencode('Penawaran '.$quote->number) }}">Email</a></div>
</section>
<form class="card" method="post" action="{{ route('admin.quotes.update', $quote) }}">@csrf @method('PUT')
<h2>Tindak lanjut</h2>
<div class="f"><label class="l" for="status">Status</label><select class="sel" id="status" name="status">@foreach (\App\Models\QuoteRequest::STATUSES as $k => $l)<option value="{{ $k }}" @selected($quote->status === $k)>{{ $l }}</option>@endforeach</select></div>
<div class="f"><label class="l" for="quoted_price">Harga yang ditawarkan (Rp)</label><input class="inp" id="quoted_price" name="quoted_price" type="number" min="0" step="500" value="{{ old('quoted_price', $quote->quoted_price) }}"></div>
<div class="f"><label class="l" for="admin_note">Catatan internal</label><textarea class="txt" id="admin_note" name="admin_note" rows="4" placeholder="Hanya terlihat oleh admin">{{ old('admin_note', $quote->admin_note) }}</textarea></div>
<button class="btn p" type="submit">Simpan</button>
</form>
</div></div>
@endsection
