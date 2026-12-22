<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Matrix approval: siapa (NIK) berperan apa pada tiap permit, dan di level berapa
class ApprovalConfig extends Model
{
    protected $guarded = [];

    protected $casts = ['valid_fr' => 'date', 'valid_to' => 'date'];

    // Email tidak diisi di form: selalu diambil dari data Pengguna sesuai NIK
    protected static function booted(): void
    {
        static::saving(fn ($c) => $c->email_approval = User::where('nik', $c->nik)->value('email') ?? $c->email_approval);
    }

    // Relasi ke master permit dan ke user (lewat NIK)
    public function permit() { return $this->belongsTo(MasterPermit::class, 'permit_id', 'permit_id'); }

    public function user() { return $this->belongsTo(User::class, 'nik', 'nik')->withTrashed(); }

    /** Hanya konfigurasi yang masih berlaku hari ini. */
    public function scopeActive($q)
    {
        return $q->where(fn ($w) => $w->whereNull('valid_fr')->orWhere('valid_fr', '<=', today()))
                 ->where(fn ($w) => $w->whereNull('valid_to')->orWhere('valid_to', '>=', today()));
    }
}
