@extends('admin.layout')

@section('title', 'Pesanan '.$order->number)
@section('actions')<a class="btn sm" href="{{ route('admin.orders.index') }}">← Daftar</a>@endsection

@section('content')
@php
    $stages = \App\Models\Order::STAGES;
    $idx = array_search($order->status, $stages, true);
    $closed = in_array($order->status, ['expired', 'cancelled'], true);
    $next = $order->nextStage();
    $canReview = in_array($order->status, ['paid', 'design_check'], true);
    $canCancel = ! in_array($order->status, ['shipped', 'delivered', 'expired', 'cancelled'], true);
@endphp
<div class="grid g2">
<div style="display:grid;gap:14px;align-content:start">
<section class="card"><h2>Status @include('admin._status', ['order' => $order])</h2>
@if ($closed)
<p class="note">Pesanan ini {{ mb_strtolower($order->statusLabel()) }}.</p>
@if ($order->refund_status === 'pending')
<div class="flash bad">Pelanggan sudah membayar @rupiah($order->total). Kembalikan dananya, lalu catat di sini.</div>
<form method="post" action="{{ route('admin.orders.refund', $order) }}" class="row2">@csrf
<input class="inp" name="refund_note" placeholder="Contoh: transfer BCA a.n. Budi, 19 Des" aria-label="Catatan refund" style="flex:1 1 220px;width:auto" required>
<button class="btn p sm" type="submit">Tandai refund selesai</button></form>
@elseif ($order->refund_status === 'done')
<p><span class="st ok">Refund selesai</span> <span class="note">{{ $order->refunded_at?->translatedFormat('j M Y') }} · {{ $order->refund_note }}</span></p>
@endif
@elseif ($order->isPending())
<p class="note">Menunggu pembayaran. Status berubah otomatis saat gateway mengirim konfirmasi.</p>
<form method="post" action="{{ route('admin.orders.check', $order) }}">@csrf<button class="btn sm" type="submit">Cek status ke gateway</button></form>
@else
<div class="steps">@foreach ($stages as $i => $s)<div class="sp @if ($i < $idx) done @elseif ($i === $idx) cur @endif"><i></i>{{ \App\Models\Order::LABELS[$s] }}</div>@endforeach</div>
@if ($next === 'production' && ! $order->designsApproved())
<p class="note">Setujui semua file desain dulu sebelum masuk produksi.</p>
@elseif ($next)
<form method="post" action="{{ route('admin.orders.advance', $order) }}">@csrf
@if ($next === 'shipped')
<div class="f" style="max-width:320px"><label class="l" for="tracking_number">Nomor resi {{ $order->courier_label }}</label><input class="inp" id="tracking_number" name="tracking_number" value="{{ old('tracking_number') }}" placeholder="Masukkan nomor resi" required>@error('tracking_number')<div class="err">{{ $message }}</div>@enderror</div>
@endif
<button class="btn p" type="submit">{{ $next === 'shipped' ? 'Tandai Dikirim' : 'Ubah ke "'.\App\Models\Order::LABELS[$next].'"' }}</button>
</form>
@endif
@endif
@if ($canCancel)
<form class="mt" method="post" action="{{ route('admin.orders.cancel', $order) }}" data-confirm="Batalkan pesanan {{ $order->number }}? Pelanggan perlu dihubungi untuk pengembalian dana bila sudah membayar.">@csrf
<button class="btn sm" type="submit" style="color:var(--bad)">Batalkan pesanan</button></form>
@endif
</section>

<section class="card"><h2>Produk dan file desain</h2>
@foreach ($order->items as $item)
<div class="grid g2e" style="padding:12px 0;border-bottom:1px solid var(--line)">
<div><b style="color:var(--ink)">{{ $item->name }}</b><div class="note">{{ $item->spec }}</div><div class="mt">@rupiah($item->price)</div>@if ($item->note)<div class="note mt">Catatan: {{ $item->note }}</div>@endif</div>
<div>
@if ($item->design_file_path)
<div class="art">{{ $item->design_file_name }}@if ($item->design_revision)<br>revisi ke-{{ $item->design_revision }}@endif</div>
@else
<div class="art">Tanpa file desain</div>
@endif
<div class="row2 sp-b mt">
@if ($item->design_status === 'approved')<span class="st ok">Desain disetujui</span>@elseif ($item->design_status === 'revision')<span class="st bad">Perlu revisi</span>@else<span class="st wait">Menunggu pemeriksaan</span>@endif
@if ($item->design_file_path)<a href="{{ route('admin.orders.download', [$order, $item]) }}">Unduh</a>@endif
</div>
@if ($item->design_status === 'revision' && $item->design_note)<p class="note">Catatan revisi: {{ $item->design_note }}</p>@endif
@if ($canReview)
<form class="row2 mt" method="post" action="{{ route('admin.orders.design', [$order, $item]) }}">@csrf
<button class="btn sm p" name="decision" value="approved" type="submit">Setujui</button>
<input class="inp" name="note" placeholder="Catatan revisi" aria-label="Catatan revisi untuk {{ $item->name }}" style="flex:1 1 140px;width:auto">
<button class="btn sm" name="decision" value="revision" type="submit">Minta revisi</button>
</form>
@endif
</div></div>
@endforeach
</section>
</div>

<div style="display:grid;gap:14px;align-content:start">
<section class="card"><h2>Pelanggan</h2>
<b style="color:var(--ink)">{{ $order->user->name }}</b><div class="note">{{ $order->user->email }}@if ($order->user->phone) · {{ $order->user->phone }}@endif</div>
<div class="mt note">Penerima</div><div>{{ $order->recipient_name }} · {{ $order->recipient_phone }}</div>
<div style="font-size:12.5px">{{ $order->fullAddress() }}</div>
<div class="mt note">Kurir</div><div>{{ $order->courier_label }} · @rupiah($order->shipping_cost)@if ($order->weight) · {{ number_format($order->weight / 1000, 1, ',', '.') }} kg @endif</div>
@if ($order->tracking_number)<div class="mt note">Resi</div><div class="mono">{{ $order->tracking_number }}</div>@endif
</section>
<section class="card"><h2>Pembayaran</h2>
<div class="row2 sp-b"><span>Subtotal</span><span>@rupiah($order->subtotal)</span></div>
@if ($order->discount)<div class="row2 sp-b"><span>Diskon {{ $order->promo_code }}</span><span>− @rupiah($order->discount)</span></div>@endif
<div class="row2 sp-b"><span>Ongkir</span><span>@rupiah($order->shipping_cost)</span></div>
<div class="row2 sp-b"><span>Biaya layanan</span><span>@rupiah($order->service_fee)</span></div>
<div class="row2 sp-b mt"><b style="color:var(--ink)">Total</b><b style="color:var(--ink)">@rupiah($order->total)</b></div>
<div class="note mt">{{ ucfirst($order->payment?->gateway ?? '-') }} · {{ $order->payment?->status ?? '-' }}@if ($order->payment?->reference) · <span class="mono">{{ $order->payment->reference }}</span>@endif</div>
</section>
<section class="card"><h2>Riwayat</h2><ul class="tl">
@foreach ($order->logs->reverse() as $log)
<li><i></i><div><b style="color:var(--ink)">{{ $log->title }}</b>@if ($log->note)<small>{{ $log->note }}</small>@endif<small>{{ $log->created_at->translatedFormat('j M Y · H.i') }}</small></div></li>
@endforeach
</ul></section>
</div></div>
@endsection
