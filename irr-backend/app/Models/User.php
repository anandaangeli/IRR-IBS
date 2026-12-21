<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    // Email diganti di menu Pengguna => alamat notifikasi di approval matrix ikut berganti
    protected static function booted(): void
    {
        static::updated(function ($u) {
            if ($u->wasChanged('email')) {
                ApprovalConfig::where('nik', $u->nik)->update(['email_approval' => $u->email]);
            }
        });
    }

    /**
     * Kolom yang boleh diisi sekaligus (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'nik', 'name', 'email', 'password', 'company_code', 'department', 'role', 'is_active',
    ];

    /**
     * Kolom yang disembunyikan saat user diubah jadi JSON (agar password tidak bocor).
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Pengubahan tipe data otomatis: tanggal, password di-hash, is_active jadi true/false.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
