@extends('layouts.app')

@section('title', 'Checkout — CetakPro')

@section('content')
@include('partials.steps', ['step' => 2])
<div class="page-bg"><div class="wrap" style="padding-top:45px;padding-bottom:57.5px">
<div class="empty"><b style="font-size:18.5px">{{ $hasCart ? 'Belum ada produk yang dipilih' : 'Keranjang Anda masih kosong' }}</b>
<span style="color:var(--muted)">{{ $hasCart ? 'Pilih produk yang ingin dibeli di keranjang, lalu lanjut ke checkout.' : 'Pilih produk cetak terlebih dahulu, lalu kembali ke sini untuk checkout.' }}</span>
<a class="btn btn-blue" href="{{ $hasCart ? route('cart.index') : route('products.index') }}">{{ $hasCart ? 'Ke Keranjang' : 'Belanja Sekarang' }}</a></div>
</div></div>
@endsection
