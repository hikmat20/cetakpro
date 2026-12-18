@extends('layouts.app')

@section('title', 'Buat kata sandi baru — '.config('shop.name'))

@section('content')
<div class="page-bg"><div class="wrap" style="padding-top:38px;padding-bottom:57.5px"><div style="max-width:420px;margin:0 auto">
<form class="box" method="post" action="{{ route('password.update') }}" novalidate>
@csrf
<input type="hidden" name="token" value="{{ $token }}">
<div><h1 class="h2" style="font-size:24px">Buat kata sandi baru</h1></div>
<div class="f"><label for="email">Email</label><input class="inp" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email">
@error('email')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="password">Kata sandi baru</label><input class="inp" id="password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password">
@error('password')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="password_confirmation">Ulangi kata sandi</label><input class="inp" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"></div>
<button class="btn btn-blue" type="submit">Simpan Kata Sandi</button>
</form>
</div></div></div>
@endsection
