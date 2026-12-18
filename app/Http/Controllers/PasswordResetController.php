<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot');
    }

    /** Selalu menampilkan pesan yang sama agar tidak membocorkan email mana yang terdaftar. */
    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email']], ['email.required' => 'Email wajib diisi.', 'email.email' => 'Masukkan email yang valid.']);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => 'Tunggu sebentar sebelum meminta tautan lagi.']);
        }

        return back()->with('sent', true);
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], ['password.min' => 'Kata sandi minimal 8 karakter.', 'password.confirmed' => 'Konfirmasi kata sandi tidak sama.', 'required' => ':attribute wajib diisi.'], ['password' => 'Kata sandi']);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
        }

        $user = User::where('email', $request->input('email'))->first();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'orders.index')->with('toast', 'Kata sandi diperbarui.');
    }
}
