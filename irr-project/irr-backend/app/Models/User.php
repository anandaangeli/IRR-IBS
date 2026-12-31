<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    // SoftDeletes: pengguna yang dihapus (mis. resign) tidak bisa masuk lagi, tapi namanya tetap muncul di riwayat dokumen
    use HasFactory, Notifiable, SoftDeletes;

    // Email diganti di menu Pengguna => alamat notifikasi di approval matrix ikut berganti
    protected static function booted(): void
    {
        // Dihapus: keluarkan dari approval matrix supaya tidak lagi menerima giliran dokumen
        static::deleted(fn ($u) => ApprovalConfig::where('nik', $u->nik)->delete());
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
        'nik', 'name', 'salutation', 'email', 'password', 'company_code', 'department', 'role', 'is_active',
    ];

    // Nama dengan sapaan sopan; kalau sapaan belum diisi dipakai "Bapak/Ibu"
    public function getPoliteNameAttribute(): string
    {
        return ($this->salutation ?: 'Bapak/Ibu').' '.$this->name;
    }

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
