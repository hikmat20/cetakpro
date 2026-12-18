@extends('layouts.app')

@section('title', 'Akun saya — '.config('shop.name'))

@section('content')
<section class="page-h"><div class="wrap">
@include('partials.crumb', ['items' => [['Beranda', route('home')], ['Akun saya', null]]])
<h1>Akun saya</h1><p>Data ini dipakai untuk konfirmasi pesanan dan dihubungi soal revisi desain.</p>
</div></section>
<section class="sec" style="padding:26px 0 57px"><div class="wrap" style="display:grid;gap:18px;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));align-items:start">
<form class="box" method="post" action="{{ route('account.update') }}" novalidate>
@csrf @method('PUT')
<h2 style="font-size:18.5px;font-weight:700">Data diri</h2>
<div class="f"><label for="name">Nama</label><input class="inp" id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name">@error('name')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="email">Email</label><input class="inp" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email">@error('email')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="phone">No. WhatsApp</label><input class="inp" id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" placeholder="08xx xxxx xxxx" autocomplete="tel">@error('phone')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<button class="btn btn-blue" type="submit">Simpan</button>
</form>
<form class="box" method="post" action="{{ route('account.password') }}" novalidate>
@csrf @method('PUT')
<h2 style="font-size:18.5px;font-weight:700">Ganti kata sandi</h2>
<div class="f"><label for="current_password">Kata sandi sekarang</label><input class="inp" id="current_password" name="current_password" type="password" autocomplete="current-password">@error('current_password')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="password">Kata sandi baru</label><input class="inp" id="password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password">@error('password')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="password_confirmation">Ulangi kata sandi baru</label><input class="inp" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"></div>
<button class="btn btn-line" type="submit">Ganti Kata Sandi</button>
<a href="{{ route('password.request') }}" style="font-size:12.5px">Lupa kata sandi sekarang?</a>
</form>
</div></section>
@endsection
