@extends('layouts.app')

@section('title', 'Keranjang — CetakPro')

@section('content')
<section class="page-h"><div class="wrap">
@include('partials.crumb', ['items' => [['Beranda', route('home')], ['Keranjang', null]]])
<h1>Keranjang belanja</h1>
@if ($items->isNotEmpty())<p>Centang produk yang ingin dibeli sekarang. Produk yang tidak dicentang tetap tersimpan di keranjang.</p>@endif
</div></section>

<section class="sec" style="padding:26px 0 57px"><div class="wrap">
@if ($items->isEmpty())
<div class="empty"><b style="font-size:18.5px">Keranjang Anda masih kosong</b><span style="color:var(--muted)">Pilih produk cetak yang Anda butuhkan, lalu tambahkan ke keranjang.</span><a class="btn btn-blue" href="{{ route('products.index') }}">Belanja Sekarang</a></div>
@else
<form method="post" action="{{ route('cart.select') }}" id="cartform">
@csrf
<div class="co-main"><div class="co-l">
<div class="box" style="padding:11px 16px;flex-direction:row;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px 13px">
<label class="chk" style="align-items:center;font-size:12.5px;font-weight:500;color:var(--ink)"><input type="checkbox" id="all" @checked($selectedCount === $items->count())><span>Pilih semua ({{ $items->count() }} produk)</span></label>
@if ($selectedCount > 0)<button type="submit" class="rm-all" formaction="{{ route('cart.removeSelected') }}">Hapus yang dipilih</button>@endif
</div>
@foreach ($items as $row)
@php $selected = $row['selected'] ?? true; @endphp
<div class="crow @if ($selected) on @endif">
<input type="checkbox" name="selected[]" value="{{ $row['id'] }}" @checked($selected) aria-label="Pilih {{ $row['product']->name }}">
<a href="{{ route('products.show', $row['product']) }}" tabindex="-1" aria-hidden="true"><img src="{{ $row['product']->imageUrl() }}" alt=""></a>
<div class="cinfo"><a class="cn" href="{{ route('products.show', $row['product']) }}">{{ $row['product']->name }}</a><small>{{ $row['spec'] }}</small>
@if (! empty($row['file_name']))<small>File: {{ $row['file_name'] }}</small>@endif
<button type="submit" class="rm" formaction="{{ route('cart.remove', $row['id']) }}">Hapus</button></div>
<strong>@rupiah($row['price'])</strong>
</div>
@endforeach
<noscript><button class="btn btn-soft btn-sm" type="submit">Perbarui pilihan</button></noscript>
</div>
<aside class="sum" aria-label="Ringkasan belanja"><h2>Ringkasan belanja</h2>
<div class="ln"><span>Produk dipilih</span><b>{{ $selectedCount }} dari {{ $items->count() }}</b></div>
<div class="ln"><span>Subtotal</span><b>@rupiah($subtotal)</b></div>
<span style="font-size:11px;line-height:1.5;color:var(--muted)">Ongkos kirim, biaya layanan, dan kode promo dihitung di halaman checkout.</span>
<div class="tot"><span>Total sementara</span><b>@rupiah($subtotal)</b></div>
@if ($selectedCount > 0)
<a class="btn btn-red" href="{{ route('checkout') }}" style="padding:14.5px 17.5px;font-size:14.5px">Checkout ({{ $selectedCount }} produk)</a>
@else
<button type="button" class="btn btn-red" disabled style="padding:14.5px 17.5px;font-size:14.5px">Checkout</button>
<span class="err" style="text-align:center">Pilih minimal satu produk untuk melanjutkan</span>
@endif
<a class="btn btn-soft btn-sm" href="{{ route('products.index') }}">Lanjut Belanja</a>
</aside></div>
</form>
@endif
</div></section>
@endsection
