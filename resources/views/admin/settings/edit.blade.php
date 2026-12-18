@extends('admin.layout')

@section('title', 'Pengaturan')

@section('content')
@php $xendit = config('shop.gateway') === 'xendit'; @endphp
@php $ro = config('shop.shipping') === 'rajaongkir'; @endphp
<form method="post" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')
<div class="grid g2e">
<section class="card"><h2>Toko</h2>
<div class="f"><label class="l" for="shop_name">Nama toko</label><input class="inp" id="shop_name" name="shop_name" value="{{ old('shop_name', config('shop.name')) }}"></div>
<div class="f"><label class="l" for="whatsapp">WhatsApp CS</label><input class="inp" id="whatsapp" name="whatsapp" value="{{ old('whatsapp', config('shop.whatsapp')) }}"></div>
<div class="fg">
<div class="f"><label class="l" for="service_fee">Biaya layanan (Rp)</label><input class="inp" id="service_fee" name="service_fee" type="number" min="0" value="{{ old('service_fee', config('shop.service_fee')) }}"></div>
<div class="f"><label class="l" for="payment_expiry_hours">Batas bayar (jam)</label><input class="inp" id="payment_expiry_hours" name="payment_expiry_hours" type="number" min="1" max="168" value="{{ old('payment_expiry_hours', config('shop.payment_expiry_hours')) }}"></div>
</div></section>

<section class="card"><h2>Pengiriman · RajaOngkir <span class="st {{ $ro ? 'ok' : 'wait' }}">{{ $ro ? 'Aktif' : 'Tarif tetap' }}</span></h2>
<div class="f"><label class="l" for="rajaongkir_origin_label">Lokasi asal toko</label><input class="inp" id="rajaongkir_origin_label" name="rajaongkir_origin_label" value="{{ old('rajaongkir_origin_label', config('shop.rajaongkir.origin_label')) }}" placeholder="Cibiru, Bandung, Jawa Barat"></div>
<div class="f"><label class="l" for="rajaongkir_origin">ID lokasi asal</label><input class="inp mono" id="rajaongkir_origin" name="rajaongkir_origin" value="{{ old('rajaongkir_origin', config('shop.rajaongkir.origin')) }}" placeholder="dari pencarian destinasi RajaOngkir"></div>
<fieldset style="border:0;padding:0;margin:0"><legend class="l">Kurir yang ditampilkan</legend><div class="row2">
@foreach ($couriers as $code => $label)
<label class="row2" style="margin-right:10px"><span class="sw"><input type="checkbox" name="couriers[]" value="{{ $code }}" @checked(in_array($code, $active, true))><i></i></span>{{ $label }}</label>
@endforeach
</div></fieldset>
@unless ($ro)<p class="note mt">Aktifkan dengan <span class="mono">SHIPPING_PROVIDER=rajaongkir</span> dan API key di <span class="mono">.env</span>.</p>@endunless
</section>

<section class="card"><h2>Pembayaran · Xendit <span class="st {{ $xendit ? 'ok' : 'wait' }}">{{ $xendit ? 'Aktif' : 'Simulasi' }}</span></h2>
<div class="f"><label class="l">URL webhook (salin ke dashboard Xendit)</label><input class="inp mono" value="{{ route('webhook.xendit') }}" readonly></div>
<p class="note">Secret key dan callback token disimpan di <span class="mono">.env</span>, tidak ditampilkan di panel.@if (config('shop.simulate_payment')) Tombol bayar uji coba sedang aktif (<span class="mono">SIMULATE_PAYMENT=true</span>).@endif</p>
</section>

<section class="card"><h2>Akun admin</h2>
<p>{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
<p class="note">Tambah admin atau operator dari server: <span class="mono">php artisan admin:create email@toko.id --role=operator</span>. Operator hanya bisa membuka dashboard dan pesanan.</p>
</section>
</div>
<div class="row2 mt"><button class="btn p" type="submit">Simpan pengaturan</button></div>
</form>
@endsection
