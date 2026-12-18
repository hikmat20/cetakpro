@extends('layouts.app')

@section('title', 'Lupa kata sandi — '.config('shop.name'))

@section('content')
<div class="page-bg"><div class="wrap" style="padding-top:38px;padding-bottom:57.5px"><div style="max-width:420px;margin:0 auto">
<form class="box" method="post" action="{{ route('password.email') }}" novalidate>
@csrf
<div><h1 class="h2" style="font-size:24px">Lupa kata sandi</h1><p style="margin-top:6px;font-size:12.5px;color:var(--text)">Masukkan email akun Anda. Kami kirim tautan untuk membuat kata sandi baru.</p></div>
@if (session('sent'))
<div class="note" role="status"><span>Bila email itu terdaftar, tautan sudah kami kirim. Periksa juga folder spam. Tautan berlaku 60 menit.</span></div>
@endif
<div class="f"><label for="email">Email</label><input class="inp" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" autofocus>
@error('email')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<button class="btn btn-blue" type="submit">Kirim Tautan</button>
<a href="{{ route('login') }}" style="font-size:12.5px;text-align:center">Kembali ke halaman masuk</a>
</form>
</div></div></div>
@endsection
