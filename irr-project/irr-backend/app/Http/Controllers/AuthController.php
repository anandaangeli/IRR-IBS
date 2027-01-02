<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;

class AuthController extends Controller
{
    // Tampilkan halaman login
    public function show()
    {
        return Inertia::render('Auth/Login', ['login' => request('u')]); // NIK dari tautan email
    }

    // Login memakai NIK saja; akun nonaktif ditolak
    public function login(Request $request)
    {
        // Pesan kolom kosong dibuat berbahasa Indonesia
        $data = $request->validate(
            ['login' => 'required|string', 'password' => 'required|string'],
            ['login.required' => 'NIK wajib diisi.', 'password.required' => 'Password wajib diisi.'],
        );
        // Maksimal 5 kali salah per NIK dan alamat IP, lalu terkunci 1 menit
        $key = 'login:'.mb_strtolower($data['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['login' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.'])->onlyInput('login');
        }
        $user = User::where('nik', $data['login'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['login' => 'NIK atau password salah.'])->onlyInput('login');
        }
        RateLimiter::clear($key);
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
