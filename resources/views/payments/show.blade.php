@extends('layouts.app')

@section('title', 'Pembayaran '.$order->number.' — CetakPro')

@section('content')
@php
    $paid = ! $order->isPending() && $order->status !== 'expired' && $order->status !== 'cancelled';
    $closed = in_array($order->status, ['expired', 'cancelled'], true);
    $how = [
        'Buka aplikasi atau situs pembayaran sesuai metode yang Anda pilih ('.(config('shop.payment_methods.'.$order->payment_method.'.label', 'Xendit')).').',
        'Masukkan nomor atau kode pembayaran yang tertera, lalu periksa nama penerima: CetakPro.',
        'Masukkan nominal '.\App\Support\Format::rupiah($order->total).' persis seperti tertera, lalu konfirmasi transaksi.',
        'Simpan bukti pembayaran. Status pesanan berubah otomatis setelah pembayaran terverifikasi.',
    ];
@endphp
@include('partials.steps', ['step' => $paid ? 4 : 3])
<div class="page-bg"><div class="wrap" style="padding-top:25.5px;padding-bottom:57.5px">
<div class="pay-top">
<div><h1>{{ $paid ? 'Pembayaran diterima' : ($closed ? 'Pesanan tidak aktif' : 'Selesaikan pembayaran Anda') }}</h1>
<p>Pesanan <b class="mono" style="color:#fff">#{{ $order->number }}</b> {{ $paid ? 'sedang diproses.' : ($closed ? $order->statusLabel().'.' : 'akan diproses begitu pembayaran kami terima.') }}</p></div>
@if ($order->isPending())<div><div style="font-size:11px;color:#C9D6F5;text-transform:uppercase;letter-spacing:.06em;font-weight:600">Bayar dalam</div><div class="cd" id="cd" data-deadline="{{ $order->expires_at->getTimestamp() * 1000 }}"></div></div>@endif
</div>

<div class="co-main"><div class="co-l">
@if ($order->isPending())
<section class="box" id="mbox">
@if ($hosted)
<h2 style="font-size:18.5px;font-weight:700">Bayar lewat Xendit</h2>
<p style="font-size:12.5px;line-height:1.6;color:var(--text)">Pilih Virtual Account bank, QRIS, e-wallet, atau kartu di halaman pembayaran Xendit. Pesanan Anda diproses otomatis begitu pembayaran terkonfirmasi.</p>
@if ($invoiceUrl)<a class="btn btn-red" href="{{ $invoiceUrl }}" style="padding:14.5px 17.5px;font-size:14.5px">Bayar Sekarang</a>@endif
<form method="post" action="{{ route('payments.check', $order) }}">@csrf<button class="btn btn-line" type="submit" style="width:100%">Saya sudah bayar, cek status</button></form>
@elseif ($order->payment_method === 'va')
@php $va = \App\Services\Payment\SimulatedGateway::vaNumber($order, $bank); @endphp
<h2 style="font-size:18.5px;font-weight:700">Transfer Bank (Virtual Account)</h2>
<div><span class="lbl" style="font-size:11.5px">Pilih bank</span><div class="pills">
@foreach ($banks as $i => $b)<a class="pill @if ($i === $bank) on @endif" href="{{ route('payments.show', ['order' => $order, 'bank' => $i]) }}" style="min-width:96px;font-weight:600;text-align:center" @if ($i === $bank) aria-current="true" @endif>{{ $b[0] }}</a>@endforeach
</div></div>
<div class="vabox"><small>Nomor Virtual Account {{ $banks[$bank][0] }}</small><div class="row" style="align-items:center;justify-content:space-between"><span class="va" id="va">{{ $va }}</span><button type="button" class="btn btn-line btn-sm" id="copy" data-value="{{ str_replace(' ', '', $va) }}">Salin</button></div><small>Nomor di atas hanya contoh uji coba.</small></div>
@elseif ($order->payment_method === 'qris')
<h2 style="font-size:18.5px;font-weight:700">QRIS</h2>
<div class="qr">{!! \App\Support\FakeQr::svg($order->number) !!}</div>
<p style="text-align:center;font-size:11.5px;color:var(--muted)">Scan dengan aplikasi bank atau e-wallet apa pun. Kode di atas hanya contoh uji coba.</p>
@elseif ($order->payment_method === 'ewallet')
<h2 style="font-size:18.5px;font-weight:700">E-Wallet</h2>
<div><span class="lbl" style="font-size:11.5px">Pilih dompet digital</span><div class="pills" id="ew">@foreach ($ewallets as $i => $w)<button type="button" class="pill @if ($i === 0) on @endif" style="min-width:96px;font-weight:600">{{ $w }}</button>@endforeach</div></div>
<div class="note"><span>Anda akan diarahkan ke aplikasi e-wallet untuk menyetujui pembayaran.</span></div>
@else
<h2 style="font-size:18.5px;font-weight:700">Kartu Kredit / Debit</h2>
<div class="note"><span>Anda akan diarahkan ke halaman pembayaran kartu yang aman untuk memasukkan data kartu.</span></div>
@endif
<div class="amount"><div><small>Jumlah yang harus dibayar</small><b>@rupiah($order->total)</b></div><small style="max-width:240px;line-height:1.5">Bayar sesuai nominal agar terverifikasi otomatis.</small></div>
</section>
<section class="box"><h2 style="font-size:18.5px;font-weight:700">Cara membayar</h2><ol class="how">@foreach ($how as $i => $step)<li><i>{{ $i + 1 }}</i><span style="padding-top:4px">{{ $step }}</span></li>@endforeach</ol></section>
@else
<section class="box"><div class="empty" style="border:0;padding:12px 0"><b style="font-size:16px">{{ $order->statusLabel() }}</b><span style="color:var(--muted)">{{ $paid ? 'Terima kasih. Kami mulai memeriksa file desain Anda.' : 'Batas waktu pembayaran sudah lewat. Silakan buat pesanan baru dari keranjang.' }}</span></div></section>
@endif
</div>

<aside class="sum"><h2>Detail pesanan</h2>
<div style="display:flex;flex-direction:column;gap:13px">
@foreach ($order->items as $item)
<div class="it"><img src="{{ $item->imageUrl() }}" alt="{{ $item->name }}"><div><b>{{ $item->name }}</b><small>{{ $item->spec }}</small></div><strong>@rupiah($item->price)</strong></div>
@endforeach
</div>
<div style="display:flex;flex-direction:column;gap:8px;border-top:1px solid var(--line);padding-top:14.5px">
<div class="ln"><span>Subtotal</span><b>@rupiah($order->subtotal)</b></div>
@if ($order->discount)<div class="ln"><span>Diskon</span><b style="color:#1B6B3A">− @rupiah($order->discount)</b></div>@endif
<div class="ln"><span>Ongkos kirim ({{ $order->courier_label }})</span><b>@rupiah($order->shipping_cost)</b></div>
<div class="ln"><span>Biaya layanan</span><b>@rupiah($order->service_fee)</b></div>
</div>
<div class="tot"><span>Total bayar</span><b style="font-size:21.5px">@rupiah($order->total)</b></div>
@if ($order->isPending())
@if ($simulate)
<form method="post" action="{{ route('payments.simulate', $order) }}">@csrf<button class="btn btn-blue" type="submit" style="width:100%;padding:14.5px 17.5px;font-size:14.5px">Saya Sudah Bayar (uji coba)</button></form>
@endif
<a class="btn btn-soft" href="{{ route('orders.index') }}">Bayar nanti</a>
@else
<a class="btn btn-blue" href="{{ route('orders.show', $order) }}">Lihat Pesanan</a>
@endif
<div class="note"><span>Akun Anda sudah dibuat. Pantau pesanan lewat <a href="{{ route('orders.index') }}">Pesanan saya</a>.</span></div>
</aside></div>
</div></div>
@endsection

@push('scripts')
<script>
(function () {
  var cd = document.getElementById('cd');
  if (cd) {
    var dl = parseInt(cd.getAttribute('data-deadline'), 10);
    var f = function (n) { return String(n).padStart(2, '0'); };
    var tick = function () {
      var t = Math.max(0, Math.floor((dl - Date.now()) / 1000));
      cd.textContent = f(Math.floor(t / 3600)) + ' : ' + f(Math.floor(t % 3600 / 60)) + ' : ' + f(t % 60);
    };
    tick(); setInterval(tick, 1000);
  }
  var cp = document.getElementById('copy');
  if (cp) cp.addEventListener('click', function () {
    var v = cp.getAttribute('data-value');
    var done = function (m) { var t = document.getElementById('toast'); t.textContent = m; t.classList.add('show'); setTimeout(function () { t.classList.remove('show'); }, 3000); };
    try { navigator.clipboard.writeText(v).then(function () { done('Nomor Virtual Account disalin'); }, function () { done('Salin manual: ' + v); }); } catch (e) { done('Salin manual: ' + v); }
  });
  var ew = document.getElementById('ew');
  if (ew) ew.addEventListener('click', function (e) {
    var b = e.target.closest('.pill'); if (!b) return;
    Array.prototype.forEach.call(ew.querySelectorAll('.pill'), function (x) { x.classList.toggle('on', x === b); });
  });
})();
</script>
@endpush
