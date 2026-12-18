@extends('layouts.app')

@section('title', 'Lacak Pesanan — '.config('shop.name'))

@section('content')
<div class="page-bg"><div class="wrap" style="padding-top:38px;padding-bottom:57.5px"><div style="max-width:440px;margin:0 auto">
<form class="box" method="get" action="{{ route('tracking') }}" novalidate>
<div><h1 class="h2" style="font-size:24px">Lacak pesanan</h1><p style="margin-top:6px;font-size:12.5px;color:var(--text)">Masukkan nomor pesanan dan email yang dipakai saat checkout. Nomor pesanan ada di email konfirmasi.</p></div>
@isset($notFound)<div class="flash-err" role="alert">Pesanan tidak ditemukan. Periksa lagi nomor pesanan dan email.</div>@endisset
<div class="f"><label for="no">Nomor pesanan</label><input class="inp mono" id="no" name="no" value="{{ request('no') }}" placeholder="CP-2612-0001" autocomplete="off" required></div>
<div class="f"><label for="email">Email</label><input class="inp" id="email" name="email" type="email" value="{{ request('email') }}" placeholder="nama@email.com" autocomplete="email" required></div>
<button class="btn btn-blue" type="submit">Lacak</button>
<p style="font-size:12px;color:var(--muted);text-align:center">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a> untuk melihat semua pesanan.</p>
</form>
</div></div></div>
@endsection
