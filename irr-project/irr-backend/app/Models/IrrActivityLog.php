<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Catatan audit: siapa melakukan apa pada dokumen (hanya ditambah, tidak diubah)
class IrrActivityLog extends Model
{
    public const UPDATED_AT = null; // log tidak pernah diedit, jadi tanpa kolom updated_at

    protected $guarded = [];

    // Nilai lama/baru disimpan sebagai JSON, otomatis jadi array 
    protected $casts = ['old_values' => 'array', 'new_values' => 'array'];

    // Relasi ke dokumen induk
    public function document() { return $this->belongsTo(IrrDocument::class, 'irr_document_id'); }
}
