<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalConfig extends Model
{
    protected $guarded = [];

    protected $casts = ['valid_fr' => 'date', 'valid_to' => 'date'];

    public function permit() { return $this->belongsTo(MasterPermit::class, 'permit_id', 'permit_id'); }

    public function user() { return $this->belongsTo(User::class, 'nik', 'nik'); }

    /** Hanya konfigurasi yang masih berlaku hari ini. */
    public function scopeActive($q)
    {
        return $q->where(fn ($w) => $w->whereNull('valid_fr')->orWhere('valid_fr', '<=', today()))
                 ->where(fn ($w) => $w->whereNull('valid_to')->orWhere('valid_to', '>=', today()));
    }
}
