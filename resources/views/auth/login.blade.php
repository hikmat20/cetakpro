@extends('layouts.app')

@section('title', 'Masuk — CetakPro')

@section('content')
<div class="page-bg"><div class="wrap" style="padding-top:38px;padding-bottom:57.5px"><div style="max-width:420px;margin:0 auto">
<form class="box" method="post" action="{{ route('login.store') }}" novalidate>
@csrf
<div><h1 class="h2" style="font-size:24px">Masuk ke akun</h1><p style="margin-top:6px;font-size:12.5px;color:var(--text)">Masuk untuk melacak pesanan Anda.</p></div>
<div class="f"><label for="email">Email</label><input class="inp" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" autofocus>
@error('email')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="password">Kata sandi</label><div style="position:relative"><input class="inp" id="password" name="password" type="password" placeholder="Kata sandi Anda" autocomplete="current-password" style="padding-right:48px"><button type="button" data-pw-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false" style="position:absolute;right:2px;top:0;width:44px;height:44px;border:0;background:none;display:flex;align-items:center;justify-content:center;color:var(--muted)"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
@error('password')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap"><label class="chk"><input type="checkbox" name="remember" value="1"><span>Ingat saya di perangkat ini</span></label><a href="{{ route('password.request') }}" style="font-size:12.5px">Lupa kata sandi?</a></div>
<button class="btn btn-blue" type="submit">Masuk</button>
<div class="note"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex:none;margin-top:1px"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg><span>Belum punya akun? Akun dibuat otomatis saat <a href="{{ route('products.index') }}">checkout pertama</a>.</span></div>
</form>
</div></div></div>
@endsection
