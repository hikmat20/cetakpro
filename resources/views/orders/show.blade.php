@extends('layouts.app')

@section('title', 'Pesanan '.$order->number.' — CetakPro')

@section('content')
<section class="page-h"><div class="wrap">
@include('partials.crumb', ['items' => [['Beranda', route('home')], ['Pesanan saya', route('orders.index')], ['#'.$order->number, null]]])
<h1>Pesanan #{{ $order->number }}</h1><p>Dibuat {{ $order->created_at->translatedFormat('j F Y, H.i') }}</p>
</div></section>
<section class="sec" style="padding:26px 0 57px"><div class="wrap"><div class="co-main">
<div class="co-l">
<section class="box"><div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;align-items:center"><h2 style="font-size:18.5px;font-weight:700">Status</h2>@include('orders._status', ['order' => $order])</div>
@include('partials.order-stages', ['order' => $order])
<ol class="tl">
@foreach ($order->logs as $log)
<li class="done @if ($loop->last) last @endif"><div class="dot"><i style="color:#fff">✓</i>@unless ($loop->last)<s></s>@endunless</div><div class="tx"><b>{{ $log->title }}</b>@if ($log->note)<small>{{ $log->note }}</small>@endif<em>{{ $log->created_at->translatedFormat('j M Y · H.i') }}</em></div></li>
@endforeach
</ol>
@if ($order->isPending())<a class="btn btn-blue" href="{{ route('payments.show', $order) }}">Bayar Sekarang</a>@endif
</section>
<section class="box"><h2 style="font-size:18.5px;font-weight:700">Produk dan file desain</h2>
<div style="display:flex;flex-direction:column;gap:16px">
@foreach ($order->items as $item)
<div style="display:flex;flex-direction:column;gap:9px;padding-bottom:14px;border-bottom:1px solid var(--line)">
<div class="it"><img src="{{ $item->imageUrl() }}" alt="{{ $item->name }}"><div><b>{{ $item->name }}</b><small>{{ $item->spec }}</small>@if ($item->design_file_name)<small>File: {{ $item->design_file_name }}@if ($item->design_revision) (revisi ke-{{ $item->design_revision }})@endif</small>@endif</div><strong>@rupiah($item->price)</strong></div>
@if (! in_array($order->status, ['pending_payment', 'expired', 'cancelled'], true))
<div>@if ($item->design_status === 'approved')<span class="status ok">Desain disetujui</span>@elseif ($item->design_status === 'revision')<span class="status bad">Perlu revisi</span>@else<span class="status wait">Desain sedang diperiksa</span>@endif</div>
@endif
@if ($item->design_status === 'revision' && $order->status === 'design_check')
<div class="note" style="align-items:flex-start"><span><b>Catatan dari tim kami:</b> {{ $item->design_note ?: 'Silakan unggah ulang file desain.' }}</span></div>
<form method="post" action="{{ route('orders.resubmit', [$order, $item]) }}" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
@csrf
<label class="sr" for="file-{{ $item->id }}">File revisi untuk {{ $item->name }}</label>
<input class="inp" id="file-{{ $item->id }}" name="file" type="file" accept=".pdf,.ai,.psd,.jpg,.jpeg,.png" required style="flex:1 1 220px">
<button class="btn btn-blue btn-sm" type="submit">Kirim File Revisi</button>
@error('file')<div class="err" role="alert" style="flex-basis:100%">{{ $message }}</div>@enderror
@error('design')<div class="err" role="alert" style="flex-basis:100%">{{ $message }}</div>@enderror
</form>
<small style="color:var(--muted)">PDF, AI, PSD, JPG, atau PNG, maksimal 50 MB.</small>
@endif
</div>
@endforeach
</div></section>
</div>
<aside class="sum"><h2>Pengiriman &amp; biaya</h2>
<div class="ln"><span>Penerima</span><b>{{ $order->recipient_name }}</b></div>
<div class="ln"><span>No. HP</span><b>{{ $order->recipient_phone }}</b></div>
<div style="font-size:12.5px;line-height:1.6;color:var(--text)">{{ $order->fullAddress() }}</div>
<div class="ln"><span>Kurir</span><b>{{ $order->courier_label }}</b></div>
@if ($order->tracking_number)
<div style="display:flex;flex-direction:column;gap:6px;background:var(--blue-l, #E8EEFC);border-radius:10px;padding:10px 12px"><small style="color:var(--muted)">Nomor resi</small>
<div style="display:flex;align-items:center;justify-content:space-between;gap:8px"><b class="mono" style="font-size:15px">{{ $order->tracking_number }}</b><button type="button" class="btn btn-line btn-sm" data-copy="{{ $order->tracking_number }}">Salin</button></div>
<small style="color:var(--muted)">Lacak di situs atau aplikasi {{ strtok($order->courier_label, ' ') }}.</small></div>
@endif
@if ($order->refund_status === 'pending')
<div class="note"><span>Pesanan dibatalkan. Dana Anda sedang kami proses untuk dikembalikan. Tim kami akan menghubungi lewat WhatsApp atau email.</span></div>
@elseif ($order->refund_status === 'done')
<div class="note"><span>Dana sudah dikembalikan pada {{ $order->refunded_at?->translatedFormat('j F Y') }}.@if ($order->refund_note) {{ $order->refund_note }}@endif</span></div>
@endif
<div style="display:flex;flex-direction:column;gap:8px;border-top:1px solid var(--line);padding-top:14.5px">
<div class="ln"><span>Subtotal</span><b>@rupiah($order->subtotal)</b></div>
@if ($order->discount)<div class="ln"><span>Diskon {{ $order->promo_code }}</span><b style="color:#1B6B3A">− @rupiah($order->discount)</b></div>@endif
<div class="ln"><span>Ongkos kirim ({{ $order->courier_label }})</span><b>@rupiah($order->shipping_cost)</b></div>
<div class="ln"><span>Biaya layanan</span><b>@rupiah($order->service_fee)</b></div>
</div>
<div class="tot"><span>Total</span><b>@rupiah($order->total)</b></div>
</aside>
</div></div></section>
@endsection
