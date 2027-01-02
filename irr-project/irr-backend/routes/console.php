<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Buat akun admin pertama di server baru, pengganti db:seed yang memakai password contoh
Artisan::command('irr:buat-admin', function () {
    $data = [
        'nik' => trim((string) $this->ask('NIK')),
        'name' => trim((string) $this->ask('Nama')),
        'email' => trim((string) $this->ask('Email')),
        'password' => (string) $this->secret('Password (minimal 8 karakter)'),
        'password_confirmation' => (string) $this->secret('Ulangi password'),
    ];
    $v = Validator::make($data, [
        'nik' => 'required|string|max:50|unique:users,nik',
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:8|confirmed',
    ], [
        'required' => ':Attribute wajib diisi.',
        'unique' => ':Attribute ini sudah dipakai.',
        'email' => 'Format email belum benar.',
        'min' => 'Password minimal :min karakter.',
        'confirmed' => 'Ulangan password tidak sama.',
    ], ['nik' => 'NIK', 'name' => 'nama', 'email' => 'email', 'password' => 'password']);
    if ($v->fails()) {
        foreach ($v->errors()->all() as $pesan) {
            $this->error($pesan);
        }

        return 1;
    }
    User::create($v->safe()->only('nik', 'name', 'email', 'password') + ['role' => 'ADMIN', 'department' => 'IT', 'is_active' => true]);
    $this->info("Admin {$data['nik']} dibuat.");

    return 0;
})->purpose('Buat akun admin pertama');
