@extends('layouts.app')

@section('title', 'Checkout — CetakPro')

@section('content')
@include('partials.steps', ['step' => 2])
<div class="page-bg"><div class="wrap" style="padding-top:25.5px;padding-bottom:57.5px"><div class="co-one">
<h1 class="h2" style="font-size:clamp(23px,3.6vw,33px);margin-bottom:19px">Checkout</h1>
@if ($errors->any())<div class="flash-err" role="alert" style="margin-bottom:14px">Lengkapi {{ $errors->count() }} kolom yang ditandai.</div>@endif
<form id="cf" method="post" action="{{ route('checkout.store') }}" novalidate>
@csrf

<section class="box"><div class="box-h"><i>1</i><h2>Produk yang dibeli</h2></div>
<div style="display:flex;flex-direction:column;gap:13px">
@foreach ($items as $row)
<div class="it"><img src="{{ $row['product']->imageUrl() }}" alt="{{ $row['product']->name }}"><div><b>{{ $row['product']->name }}</b><small>{{ $row['spec'] }}</small>@if (! empty($row['file_name']))<small>File: {{ $row['file_name'] }}</small>@endif</div><strong>@rupiah($row['price'])</strong></div>
@endforeach
</div>
<div class="bar" style="border-top:1px solid var(--line);padding-top:12px"><span style="font-size:11.5px;color:var(--muted)">{{ $items->count() }} produk dipilih @if ($others > 0)· {{ $others }} produk lain tetap di keranjang @endif</span><a class="more" href="{{ route('cart.index') }}" style="font-size:12px">Ubah pilihan di keranjang</a></div>
@error('items')<div class="err" role="alert">{{ $message }}</div>@enderror
</section>

<section class="box"><div class="box-h"><i>2</i><h2>Pengiriman</h2></div>
<div class="fg">
@include('partials.field', ['id' => 'penerima', 'label' => 'Nama penerima', 'ph' => 'Nama penerima paket', 'ac' => 'name'])
@include('partials.field', ['id' => 'hp', 'label' => 'No. HP penerima', 'type' => 'tel', 'ph' => '08xx xxxx xxxx', 'ac' => 'tel'])
@if ($live)
<div class="f" style="grid-column:1/-1;position:relative"><label for="lokasi">Cari kecamatan, kota, atau kode pos</label>
<input class="inp" id="lokasi" type="search" placeholder="Contoh: Coblong Bandung atau 40132" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="lokasi-list">
<ul id="lokasi-list" class="loc-list" role="listbox" hidden></ul>
<input type="hidden" id="dest" name="dest" value="{{ old('dest') }}">
@error('dest')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
@foreach ([['prov', 'Provinsi'], ['kota', 'Kota / Kabupaten'], ['kec', 'Kecamatan'], ['pos', 'Kode pos']] as [$id, $label])
<div class="f"><label for="{{ $id }}">{{ $label }}</label><input class="inp" id="{{ $id }}" name="{{ $id }}" value="{{ old($id) }}" readonly placeholder="Terisi dari pencarian">@error($id)<div class="err" role="alert">{{ $message }}</div>@enderror</div>
@endforeach
@else
<div class="f"><label for="prov">Provinsi</label><select class="sel" id="prov" name="prov" data-old="{{ old('prov') }}"><option value="">Pilih provinsi</option>@foreach ($regions as $province => $cities)<option @selected(old('prov') === $province)>{{ $province }}</option>@endforeach</select>@error('prov')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="kota">Kota / Kabupaten</label><select class="sel" id="kota" name="kota" data-old="{{ old('kota') }}"><option value="">Pilih kota</option></select>@error('kota')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
@include('partials.field', ['id' => 'kec', 'label' => 'Kecamatan', 'ph' => 'Nama kecamatan'])
@include('partials.field', ['id' => 'pos', 'label' => 'Kode pos', 'ph' => '5 digit', 'ac' => 'postal-code'])
@endif
</div>
<div class="f"><label for="almt">Alamat lengkap</label><textarea class="txt" id="almt" name="almt" rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, patokan">{{ old('almt') }}</textarea>@error('almt')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<fieldset><legend>Metode pengiriman</legend><div id="kur" aria-live="polite">
@if ($live)
<p id="kur-hint" style="font-size:12px;color:var(--muted)">Pilih lokasi tujuan untuk melihat ongkir.</p>
@else
@foreach ($couriers as $i => $courier)
@php $on = old('kurir', $couriers[0]['code']) === $courier['code']; @endphp
<label class="opt @if ($on) on @endif"><input type="radio" name="kurir" value="{{ $courier['code'] }}" data-price="{{ $courier['price'] }}" data-label="{{ $courier['label'] }}" @checked($on)><span><b>{{ $courier['label'] }}</b><small>{{ $courier['description'] }}</small></span><b>@rupiah($courier['price'])</b></label>
@endforeach
@endif
</div>@error('kurir')<div class="err" role="alert">{{ $message }}</div>@enderror</fieldset>
</section>

<section class="box"><div class="box-h"><i>3</i><h2>Metode pembayaran</h2></div>
@if ($hosted)
<div class="note"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex:none;margin-top:1px"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg><span>Anda memilih bank, QRIS, e-wallet, atau kartu di halaman pembayaran aman Xendit setelah menekan tombol bayar.</span></div>
@error('bayar')<div class="err" role="alert">{{ $message }}</div>@enderror
@else
<fieldset><legend class="sr">Pilih metode pembayaran</legend><div id="pay" style="margin-top:-8px">
@foreach ($methods as $code => $method)
@php $on = old('bayar', 'va') === $code; @endphp
<label class="opt @if ($on) on @endif"><input type="radio" name="bayar" value="{{ $code }}" @checked($on)><span><b>{{ $method['label'] }}</b><small>{{ $method['description'] }}</small></span></label>
@endforeach
</div>@error('bayar')<div class="err" role="alert">{{ $message }}</div>@enderror</fieldset>
@endif
</section>

<section class="box"><div class="box-h"><i>4</i><h2>Data pembeli &amp; akun</h2></div>
@auth
<div class="note"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex:none;margin-top:1px"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg><span>Anda masuk sebagai <b>{{ auth()->user()->name }}</b> ({{ auth()->user()->email }}). Pesanan ini akan tersimpan di akun tersebut.</span></div>
@else
<div class="note"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex:none;margin-top:1px"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg><span>Akun dibuat otomatis dari data ini agar Anda bisa melacak produksi dan pengiriman pesanan. Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></span></div>
<div class="fg">
@include('partials.field', ['id' => 'nama', 'label' => 'Nama lengkap', 'ph' => 'Nama sesuai identitas', 'ac' => 'name'])
@include('partials.field', ['id' => 'email', 'label' => 'Email', 'type' => 'email', 'ph' => 'nama@email.com', 'ac' => 'email'])
@include('partials.field', ['id' => 'wa', 'label' => 'No. WhatsApp', 'type' => 'tel', 'ph' => '08xx xxxx xxxx', 'ac' => 'tel'])
@include('partials.field', ['id' => 'sandi', 'label' => 'Buat kata sandi', 'type' => 'password', 'ph' => 'Minimal 8 karakter', 'ac' => 'new-password'])
</div>
<label class="chk"><input type="checkbox" id="same"><span>Gunakan nama dan WhatsApp ini sebagai data penerima</span></label>
@endauth
<label class="chk"><input type="checkbox" id="agree" name="agree" value="1" @checked(old('agree'))><span>Saya setuju dengan <a href="{{ url('/halaman/syarat-ketentuan') }}" target="_blank" rel="noopener">Syarat &amp; Ketentuan</a> dan <a href="{{ url('/halaman/kebijakan-privasi') }}" target="_blank" rel="noopener">Kebijakan Privasi</a> {{ config('shop.name') }}.</span></label>
@error('agree')<div class="err" role="alert">{{ $message }}</div>@enderror
</section>

<section class="box sum-b" aria-label="Ringkasan biaya"><h2 style="font-size:18.5px;font-weight:700">Ringkasan biaya</h2>
<div><div class="promo-r"><label class="sr" for="promo">Kode promo</label><input class="inp" id="promo" name="promo" value="{{ old('promo') }}" placeholder="Kode promo (coba CETAKBARU)" style="min-height:44px" autocomplete="off"><button type="button" class="btn btn-dark btn-sm" id="usep" data-url="{{ route('checkout.promo') }}">Pakai</button></div><div id="pmsg" style="margin-top:6px">@error('promo')<span class="err">{{ $message }}</span>@enderror</div></div>
<div id="lines" style="display:flex;flex-direction:column;gap:8px;border-top:1px solid var(--line);padding-top:14.5px">
<div class="ln"><span>Subtotal produk ({{ $items->count() }} item)</span><b>@rupiah($quote['subtotal'])</b></div>
<div class="ln"><span>Ongkos kirim @if ($couriers)({{ $couriers[0]['label'] }})@endif</span><b>@if ($couriers)@rupiah($quote['shipping'])@else — @endif</b></div>
<div class="ln"><span>Biaya layanan</span><b>@rupiah($quote['fee'])</b></div>
</div>
<div class="tot"><span>Total bayar</span><b id="total">@rupiah($quote['total'])</b></div>
<button class="btn btn-red" type="submit" style="padding:14.5px 17.5px;font-size:14.5px">@guest Buat Akun &amp; @endguest Bayar Sekarang</button>
<span style="font-size:11px;line-height:1.5;color:var(--muted);text-align:center">@guest Dengan melanjutkan, akun Anda dibuat otomatis dan tautan pesanan dikirim ke email Anda.@else Pesanan akan tersimpan di akun Anda.@endguest</span>
</section>
</form>
</div></div></div>

@php $checkoutData = ['subtotal' => $quote['subtotal'], 'fee' => $fee, 'items' => $items->count(), 'regions' => $regions, 'live' => $live, 'urls' => ['lokasi' => route('checkout.locations'), 'ongkir' => route('checkout.rates')], 'oldKurir' => old('kurir')]; @endphp
<script type="application/json" id="checkout-data">{!! json_encode($checkoutData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@push('scripts')
<script src="{{ \App\Support\Asset::url('js/checkout.js') }}" defer></script>
@endpush
