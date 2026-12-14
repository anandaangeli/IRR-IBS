<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class AuthController extends Controller
{
    // Tampilkan halaman login
    public function show()
    {
        return Inertia::render('Auth/Login', ['login' => request('u')]); // NIK dari tautan email
    }

    // Login memakai NIK atau email; akun nonaktif ditolak
    public function login(Request $request)
    {
        // Pesan kolom kosong dibuat berbahasa Indonesia
        $data = $request->validate(
            ['login' => 'required|string', 'password' => 'required|string'],
            ['login.required' => 'NIK atau email wajib diisi.', 'password.required' => 'Password wajib diisi.'],
        );
        $user = User::where('email', $data['login'])->orWhere('nik', $data['login'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['login' => 'NIK/email atau password salah.'])->onlyInput('login');
        }
        // Buat sesi login, lalu ganti ID sesi agar aman dari pencurian sesi
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    // Hapus sesi dan kembali ke halaman login
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
