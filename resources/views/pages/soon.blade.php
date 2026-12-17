@extends('layouts.app')

@section('title', $title.' — CetakPro')

@section('content')
<section class="sec" style="padding:57px 0"><div class="wrap">
<div class="empty"><b style="font-size:18.5px">{{ $title }}</b><span style="color:var(--muted);max-width:520px">{{ $text }}</span>
<div class="row" style="justify-content:center"><a class="btn btn-blue" href="{{ route('cart.index') }}">Kembali ke Keranjang</a><a class="btn btn-soft" href="{{ $mockup }}">Lihat pratinjau di mockup</a></div></div>
</div></section>
@endsection
