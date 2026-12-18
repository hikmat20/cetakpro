<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^[0-9+\s-]{9,16}$/'],
        ], ['required' => ':attribute wajib diisi.', 'unique' => 'Email ini sudah dipakai akun lain.', 'regex' => 'Masukkan nomor yang valid.', 'email' => 'Masukkan email yang valid.'], ['name' => 'Nama', 'email' => 'Email']);

        $user->update($data);

        return back()->with('toast', 'Data akun tersimpan.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi sekarang salah.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'required' => ':attribute wajib diisi.',
        ], ['current_password' => 'Kata sandi sekarang', 'password' => 'Kata sandi baru']);

        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('toast', 'Kata sandi diganti.');
    }
}
